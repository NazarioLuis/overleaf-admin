<?php

namespace App\Http\Controllers;

use App\Overleaf\AdministrationFailure;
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
        $input = $request->validate(['confirmation' => 'required|string|max:4096', 'email' => 'required|string|email|max:254']);
        try {
            $snapshot = json_decode(Crypt::decryptString($input['confirmation']), true, flags: JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['confirmation' => 'El formulario no es válido. Vuelve a abrir la confirmación desde la ficha del usuario.']);
        }
        if (! is_array($snapshot) || ($snapshot['id'] ?? '') !== (string) $user['_id']
            || ($snapshot['action'] ?? '') !== $action || ($snapshot['actor'] ?? '') !== Auth::id()
            || ! is_int($snapshot['expires'] ?? null)) {
            throw ValidationException::withMessages(['confirmation' => 'El formulario no corresponde a esta cuenta, acción o administrador. Vuelve a abrirlo desde la ficha del usuario.']);
        }
        if ($snapshot['expires'] <= now()->timestamp) {
            throw ValidationException::withMessages(['confirmation' => 'La confirmación caducó. Vuelve a abrirla desde la ficha del usuario.']);
        }
        if (($snapshot['email'] ?? '') !== $user['email'] || ($snapshot['suspended'] ?? null) !== ! empty($user['suspended'])) {
            throw ValidationException::withMessages(['confirmation' => 'Los datos o el estado del usuario cambiaron. Actualiza su ficha y vuelve a confirmar.']);
        }
        if (mb_strtolower(trim($input['email'])) !== mb_strtolower(trim($user['email']))) {
            throw ValidationException::withMessages(['email' => 'Escribe el correo del usuario seleccionado, no el correo del administrador.']);
        }
        try {
            $valid = Auth::getProvider()->retrieveById(Auth::id()) !== null;
        } catch (\Throwable) {
            abort(503);
        }
        if (! $valid) {
            Audit::record('user_admin_authorization_rejected', $id);
            abort(403, 'Tu cuenta ya no tiene permisos administrativos.');
        }
        $lock = Cache::lock('user-admin:'.$user['_id'], 210);
        if (! $lock->get()) {
            return back()->withErrors(['email' => 'Ya hay una operación en curso sobre esta cuenta.']);
        }
        try {
            Audit::record('user_'.$action.'_requested', $id);
            try {
                $administration->execute($action, Auth::id(), (string) $user['_id'], $user['email'], (string) $request->ip());
            } catch (\Throwable $error) {
                Audit::record('user_'.$action.'_unconfirmed', $id);

                return back()->withErrors(['email' => $error instanceof AdministrationFailure ? $error->getMessage() : 'No se pudo confirmar el resultado. Comprueba la cuenta y los proyectos antes de reintentar.']);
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
