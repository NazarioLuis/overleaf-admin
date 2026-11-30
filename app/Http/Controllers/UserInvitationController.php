<?php

namespace App\Http\Controllers;

use App\Overleaf\AdministrationFailure;
use App\Overleaf\UserAdministration;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

final class UserInvitationController extends Controller
{
    public function create(UserAdministration $administration)
    {
        abort_unless($administration->enabled(), 403);

        return view('users.invite');
    }

    public function store(Request $request, UserAdministration $administration)
    {
        abort_unless($administration->enabled(), 403);
        $input = $request->validate(['email' => 'required|string|email:filter|max:254']);
        $email = mb_strtolower(trim($input['email']));
        try {
            $authorized = Auth::getProvider()->retrieveById(Auth::id()) !== null;
        } catch (\Throwable) {
            abort(503);
        }
        abort_unless($authorized, 403);
        $subject = hash('sha256', $email);
        $lock = Cache::lock('user-invite:'.$subject, 210);
        if (! $lock->get()) {
            return back()->withInput()->withErrors(['email' => 'Ya hay una invitación en curso para este correo.']);
        }
        try {
            Audit::record('user_invite_requested', $email);
            try {
                $administration->invite(Auth::id(), $email);
            } catch (\Throwable $error) {
                Audit::record('user_invite_unconfirmed', $email);

                return back()->withInput()->withErrors(['email' => $error instanceof AdministrationFailure ? $error->getMessage() : 'No se pudo confirmar la invitación. Revisa la cuenta en Overleaf antes de reintentar.']);
            }
            Audit::record('user_invite_confirmed', $email);

            return redirect()->route('users')->with('status', 'Overleaf confirmó el envío de la invitación a '.$email.'. El usuario recibirá un enlace para establecer su contraseña; revisa también la carpeta de spam.');
        } finally {
            $lock->release();
        }
    }
}
