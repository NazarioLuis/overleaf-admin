<?php

namespace App\Http\Controllers;

use App\Models\GoogleInvitationSource;
use App\Overleaf\AdministrationFailure;
use App\Overleaf\GoogleInvitationSpreadsheet;
use App\Overleaf\InvitationSpreadsheet;
use App\Overleaf\UserAdministration;
use App\Services\Audit;
use App\Services\ScheduledInvitations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class InvitationImportController extends Controller
{
    private const TTL = 7200;

    public function create(UserAdministration $administration)
    {
        abort_unless($administration->enabled(), 403);

        return view('users.import', ['source' => GoogleInvitationSource::find(Auth::id())]);
    }

    public function preview(Request $request, UserAdministration $administration, InvitationSpreadsheet $sheet, GoogleInvitationSpreadsheet $google)
    {
        abort_unless($administration->enabled(), 403);
        $input = $request->validate([
            'file' => 'required_without:google_url|prohibits:google_url|file|max:5120|extensions:xlsx,xls',
            'google_url' => 'nullable|required_without:file|prohibits:file|string|max:2048',
        ]);
        $rows = $request->hasFile('file') ? $sheet->read($request->file('file')) : $google->read($input['google_url']);
        if (! $request->hasFile('file')) {
            app(ScheduledInvitations::class)->remember(Auth::id(), $input['google_url']);
        }
        $batch = (string) Str::uuid();
        Cache::put('invitation-import:'.$batch, ['actor' => Auth::id(), 'rows' => $rows], self::TTL);
        Audit::record('user_invite_import_preview', $batch);

        return redirect()->route('users.import.show', $batch);
    }

    private function batch(string $batch): array
    {
        $data = Cache::get('invitation-import:'.$batch);
        abort_unless(is_array($data) && $data['actor'] === Auth::id(), 404, 'La importación caducó o no está disponible. Vuelve a cargar la planilla.');

        return $data;
    }

    public function show(UserAdministration $administration, string $batch)
    {
        abort_unless($administration->enabled(), 403);

        return view('users.import', ['batch' => $batch, 'rows' => $this->batch($batch)['rows'], 'source' => GoogleInvitationSource::find(Auth::id())]);
    }

    public function configure(Request $request, UserAdministration $administration, ScheduledInvitations $scheduled)
    {
        abort_unless($administration->enabled(), 403);
        $input = $request->validate(['google_url' => 'required|string|max:2048', 'enabled' => 'nullable|boolean', 'auto_invite' => 'nullable|boolean', 'interval_minutes' => 'required|integer|in:15,60,1440']);
        $scheduled->remember(Auth::id(), $input['google_url'], ['enabled' => $request->boolean('enabled'), 'auto_invite' => $request->boolean('auto_invite'), 'interval_minutes' => (int) $input['interval_minutes'], 'next_check_at' => now('UTC'), 'last_error' => null]);
        Audit::record('scheduled_invites_configured');

        return redirect()->route('users.import')->with('status', 'Enlace y programación guardados. La primera revisión se realizará en la próxima ejecución del programador.');
    }

    public function scheduled(ScheduledInvitations $scheduled, UserAdministration $administration)
    {
        abort_unless($administration->enabled(), 403);
        $source = GoogleInvitationSource::findOrFail(Auth::id());
        $batch = (string) Str::uuid();
        Cache::put('invitation-import:'.$batch, ['actor' => Auth::id(), 'rows' => $scheduled->results($source)], self::TTL);

        return redirect()->route('users.import.show', $batch);
    }

    public function send(Request $request, UserAdministration $administration, InvitationSpreadsheet $sheet, string $batch, string $index)
    {
        abort_unless($administration->enabled(), 403);
        try {
            $authorized = Auth::getProvider()->retrieveById(Auth::id()) !== null;
        } catch (\Throwable) {
            abort(503);
        }
        abort_unless($authorized, 403);
        $lock = Cache::lock('invitation-import-lock:'.$batch, 210);
        abort_unless($lock->get(), 409, 'Hay un envío en curso.');
        try {
            $data = $this->batch($batch);
            abort_unless(isset($data['rows'][$index]), 404);
            $row = $data['rows'][$index];
            if ($row['state'] !== 'pending') {
                return response()->json($row);
            }
            $emailLock = Cache::lock('user-invite:'.hash('sha256', $row['email']), 210);
            abort_unless($emailLock->get(), 409, 'Ya hay una invitación en curso para ese correo.');
            try {
                if (isset($sheet->registered([$row['email']])[$row['email']])) {
                    $row['state'] = 'existing';
                } else {
                    // Persist before executing: a lost HTTP response must never cause a second invitation.
                    $row['state'] = 'processing';
                    $row['message'] = 'En proceso o resultado sin confirmar. Revisa la cuenta antes de volver a invitar.';
                    $data['rows'][$index] = $row;
                    Cache::put('invitation-import:'.$batch, $data, self::TTL);
                    Audit::record('user_invite_requested', $row['email']);
                    try {
                        $administration->invite(Auth::id(), $row['email']);
                        $row['state'] = 'sent';
                        $row['message'] = 'Overleaf confirmó el envío.';
                        Audit::record('user_invite_confirmed', $row['email']);
                    } catch (\Throwable $error) {
                        $row['state'] = $error instanceof AdministrationFailure && $error->reason === 'email_registered' ? 'existing' : 'failed';
                        $row['message'] = $error instanceof AdministrationFailure ? $error->getMessage() : 'Resultado sin confirmar. Revisa la cuenta antes de reintentar.';
                        Audit::record('user_invite_unconfirmed', $row['email']);
                    }
                }
                $data['rows'][$index] = $row;
                Cache::put('invitation-import:'.$batch, $data, self::TTL);

                return response()->json($row);
            } finally {
                $emailLock->release();
            }
        } finally {
            $lock->release();
        }
    }
}
