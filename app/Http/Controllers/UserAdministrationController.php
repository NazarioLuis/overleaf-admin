<?php

namespace App\Http\Controllers;

use App\Overleaf\Catalog;
use App\Overleaf\UserAdministration;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UserAdministrationController extends Controller
{
    private function target(Catalog $catalog, UserAdministration $administration, string $id): array
    {
        abort_unless($administration->enabled(), 403);
        abort_if(strtolower($id) === Auth::id(), 403, 'No puedes modificar tu propia cuenta desde esta herramienta.');
        $user = $catalog->user($id);
        abort_unless($user, 404);

        return $user;
    }

    public function confirm(Catalog $catalog, UserAdministration $administration, string $id, string $action)
    {
        $user = $this->target($catalog, $administration, $id);
        $confirmation = Crypt::encryptString(json_encode(['id' => (string) $user['_id'], 'email' => $user['email'],
            'suspended' => ! empty($user['suspended']), 'action' => $action, 'actor' => Auth::id(), 'expires' => now()->addMinutes(10)->timestamp], JSON_THROW_ON_ERROR));

        return view('users.admin', compact('user', 'action', 'confirmation'));
    }

    public function execute(Request $request, Catalog $catalog, UserAdministration $administration, string $id, string $action)
    {
        $user = $this->target($catalog, $administration, $id);
        $input = $request->validate(['confirmation' => 'required|string|max:4096', 'email' => 'required|string|email|max:254', 'password' => 'required|string|max:72']);
        try {
            $snapshot = json_decode(Crypt::decryptString($input['confirmation']), true, flags: JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            $snapshot = [];
        }
        if (! is_array($snapshot) || ($snapshot['id'] ?? '') !== (string) $user['_id'] || ($snapshot['email'] ?? '') !== $user['email']
            || $input['email'] !== $user['email'] || ($snapshot['action'] ?? '') !== $action || ($snapshot['actor'] ?? '') !== Auth::id()
            || ($snapshot['suspended'] ?? null) !== ! empty($user['suspended']) || ($snapshot['expires'] ?? 0) <= now()->timestamp) {
            throw ValidationException::withMessages(['email' => 'La confirmación no coincide o caducó. Vuelve a revisar la cuenta.']);
        }
        try {
            $valid = Auth::validate(['email' => Auth::user()->email, 'password' => $input['password']]);
        } catch (\Throwable) {
            abort(503);
        }
        if (! $valid) {
            Audit::record('user_admin_password_rejected', $id);

            return back()->withErrors(['password' => 'No se pudo revalidar tu contraseña y tus permisos.']);
        }
        $lock = Cache::lock('user-admin:'.$user['_id'], 210);
        if (! $lock->get()) {
            return back()->withErrors(['email' => 'Ya hay una operación en curso sobre esta cuenta.']);
        }
        try {
            Audit::record('user_'.$action.'_requested', $id);
            try {
                $administration->execute($action, Auth::id(), (string) $user['_id'], $user['email'], (string) $request->ip());
            } catch (\Throwable) {
                Audit::record('user_'.$action.'_unconfirmed', $id);

                return back()->withErrors(['email' => 'No se pudo confirmar el resultado. Comprueba la cuenta y los proyectos antes de reintentar.']);
            } finally {
                // Do not let an old Manager session become usable again after
                // a later reactivation, even when the native outcome is partial.
                DB::connection('sqlite')->table('sessions')->where('user_id', (string) $user['_id'])->delete();
            }
            Audit::record('user_'.$action.'_confirmed', $id);
            $message = ['delete' => 'Eliminación de la cuenta confirmada por Overleaf.', 'suspend' => 'Cuenta deshabilitada y sesiones web revocadas.', 'resume' => 'Cuenta reactivada.'][$action];

            return redirect()->route($action === 'delete' ? 'users' : 'users.show', $action === 'delete' ? [] : ['id' => $id])->with('status', $message);
        } finally {
            $lock->release();
        }
    }
}
