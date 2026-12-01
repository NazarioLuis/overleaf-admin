<?php

namespace App\Services;

use App\Models\GoogleInvitationSource;
use App\Overleaf\AdministrationFailure;
use App\Overleaf\GoogleInvitationSpreadsheet;
use App\Overleaf\InvitationSpreadsheet;
use App\Overleaf\UserAdministration;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ScheduledInvitations
{
    public function __construct(private GoogleInvitationSpreadsheet $google, private InvitationSpreadsheet $sheet, private UserAdministration $administration) {}

    public function remember(string $actor, string $url, array $settings = []): GoogleInvitationSource
    {
        GoogleInvitationSpreadsheet::exportUrl($url);
        $lock = Cache::lock('scheduled-google:'.$actor, 1200);
        if (! $lock->get()) {
            throw ValidationException::withMessages(['google_url' => 'Hay una verificación en curso. Espera a que termine antes de cambiar la programación o el enlace.']);
        }
        try {
            $source = GoogleInvitationSource::find($actor) ?? new GoogleInvitationSource(['actor_id' => $actor]);
            if (! $source->exists || $source->url !== trim($url)) {
                $source->fill(['url' => trim($url), 'enabled' => false, 'last_checked_at' => null, 'next_check_at' => null, 'last_error' => null, 'results' => []]);
            }
            $source->fill($settings)->save();

            return $source;
        } finally {
            $lock->release();
        }
    }

    public function results(GoogleInvitationSource $source): array
    {
        $attempts = DB::connection('sqlite')->table('google_invitation_attempts')->where('actor_id', $source->actor_id)->whereIn('email', array_column($source->results ?? [], 'email'))->get()->keyBy('email');

        return array_map(function ($row) use ($attempts) {
            if ($row['state'] === 'pending' && isset($attempts[$row['email']])) {
                $attempt = $attempts[$row['email']];
                $row['state'] = $attempt->state;
                $row['message'] = $attempt->message ?? '';
            }

            return $row;
        }, $source->results ?? []);
    }

    private function audit(string $actor, string $action, ?string $email = null): void
    {
        DB::connection('sqlite')->table('manager_audits')->insert(['actor_id' => $actor, 'action' => $action, 'subject_id' => $email, 'ip_address' => null, 'created_at' => now('UTC')]);
    }

    private function authorized(string $actor): bool
    {
        return $this->administration->enabled() && Auth::getProvider()->retrieveById($actor) !== null;
    }

    public function run(): array
    {
        $counts = ['checked' => 0, 'sent' => 0, 'failed' => 0];
        $budget = 5;
        // Release the SQLite read cursor before network calls or SSH processes.
        foreach (GoogleInvitationSource::where('enabled', true)->orderBy('next_check_at')->get(['actor_id']) as $item) {
            $lock = Cache::lock('scheduled-google:'.$item->actor_id, 1200);
            if (! $lock->get()) {
                continue;
            }
            try {
                $source = $item->fresh();
                if (! $source->enabled) {
                    continue;
                }
                try {
                    if (! $this->authorized($source->actor_id)) {
                        $source->update(['enabled' => false, 'last_error' => 'Programación detenida: el administrador o la integración ya no están habilitados.']);
                        $this->audit($source->actor_id, 'scheduled_invites_disabled');

                        continue;
                    }
                    if (! $source->next_check_at || $source->next_check_at->lessThanOrEqualTo(now('UTC'))) {
                        // Keep the previous result if reading Google or MongoDB fails.
                        $rows = $this->google->read($source->url);
                        $source->update(['results' => $rows, 'last_checked_at' => now('UTC'), 'next_check_at' => now('UTC')->addMinutes($source->interval_minutes), 'last_error' => null]);
                        $counts['checked']++;
                        $this->audit($source->actor_id, 'scheduled_invites_checked');
                    }
                    if (! $source->auto_invite || $source->last_error || $budget <= 0) {
                        continue;
                    }
                    $results = $this->results($source);
                    if (in_array('processing', array_column($results, 'state'), true)) {
                        $source->update(['enabled' => false, 'last_error' => 'Hay una invitación con resultado sin confirmar. Revisa la cuenta antes de continuar con la programación.']);
                        $this->audit($source->actor_id, 'scheduled_invites_disabled');

                        continue;
                    }
                    foreach ($results as $row) {
                        if ($row['state'] !== 'pending' || $budget <= 0) {
                            continue;
                        }
                        // Revalidate before every email, even when processing a long list.
                        if (! $this->authorized($source->actor_id)) {
                            throw new \RuntimeException;
                        }
                        $emailLock = Cache::lock('user-invite:'.hash('sha256', $row['email']), 210);
                        if (! $emailLock->get()) {
                            continue;
                        }
                        try {
                            if (isset($this->sheet->registered([$row['email']])[$row['email']])) {
                                $state = 'existing';
                                $message = 'Ya tiene una cuenta.';
                            } else {
                                // Record before SSH, so interruption or restart never retries an uncertain send.
                                $inserted = DB::connection('sqlite')->table('google_invitation_attempts')->insertOrIgnore(['actor_id' => $source->actor_id, 'email' => $row['email'], 'state' => 'processing', 'message' => 'Resultado sin confirmar. Revisa la cuenta antes de volver a invitar.', 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
                                if (! $inserted) {
                                    continue;
                                }
                                $budget--;
                                $this->audit($source->actor_id, 'scheduled_invite_requested', $row['email']);
                                try {
                                    $this->administration->invite($source->actor_id, $row['email']);
                                    $state = 'sent';
                                    $message = 'Overleaf confirmó el envío automático.';
                                    $counts['sent']++;
                                    $this->audit($source->actor_id, 'scheduled_invite_confirmed', $row['email']);
                                } catch (\Throwable $error) {
                                    $state = $error instanceof AdministrationFailure && $error->reason === 'email_registered' ? 'existing' : 'failed';
                                    $message = $error instanceof AdministrationFailure ? $error->getMessage() : 'Resultado sin confirmar. Revisa la cuenta antes de reintentar.';
                                    $counts['failed']++;
                                    $this->audit($source->actor_id, 'scheduled_invite_unconfirmed', $row['email']);
                                }
                            }
                            DB::connection('sqlite')->table('google_invitation_attempts')->updateOrInsert(['actor_id' => $source->actor_id, 'email' => $row['email']], ['state' => $state, 'message' => $message, 'updated_at' => now('UTC')]);
                            if ($state === 'failed') {
                                $source->update(['enabled' => false, 'last_error' => 'Programación detenida tras un fallo de envío. Revisa los resultados y el correo saliente antes de habilitarla de nuevo.']);
                                break;
                            }
                        } finally {
                            $emailLock->release();
                        }
                    }
                } catch (\Throwable) {
                    $source->update(['last_error' => 'No se pudo completar la verificación. Revisa permisos, enlace, conexión y configuración de Overleaf.', 'next_check_at' => now('UTC')->addMinutes($source->interval_minutes)]);
                    $counts['failed']++;
                    $this->audit($source->actor_id, 'scheduled_invites_failed');
                }
            } finally {
                $lock->release();
            }
        }

        return $counts;
    }
}
