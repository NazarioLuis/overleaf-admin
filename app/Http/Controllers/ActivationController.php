<?php

namespace App\Http\Controllers;

use App\Overleaf\ActivationCatalog;
use App\Overleaf\AdministrationFailure;
use App\Overleaf\Catalog;
use App\Overleaf\UserAdministration;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

final class ActivationController extends Controller
{
    public function index(Request $request, ActivationCatalog $catalog)
    {
        if ($request->query('activation') === 'activated' || $request->query('account') === 'activated') {
            return redirect()->route('users', ['state' => 'regular']);
        }
        $filters = $request->validate(['search' => 'nullable|string|max:120', 'activation' => 'nullable|in:unused,pending,expired,blocked,consumed,unknown', 'page' => 'nullable|integer|min:1|max:1000000']);

        return view('users.activations', ['users' => $catalog->users($filters), 'filters' => $filters]);
    }

    private function user(Catalog $catalog, UserAdministration $administration, string $id): array
    {
        abort_unless($administration->enabled(), 403);
        $user = $catalog->user($id);
        abort_unless($user, 404);
        abort_if(! empty($user['suspended']) || ! empty($user['holdingAccount']), 403);

        return $user;
    }

    public function confirm(Catalog $catalog, UserAdministration $administration, string $id)
    {
        return view('users.resend', ['user' => $this->user($catalog, $administration, $id)]);
    }

    public function resend(Request $request, Catalog $catalog, UserAdministration $administration, string $id)
    {
        $user = $this->user($catalog, $administration, $id);
        $input = $request->validate(['email' => 'required|string|email|max:254', 'days' => 'required|integer|in:7,14,30']);
        if (mb_strtolower(trim($input['email'])) !== mb_strtolower($user['email'])) {
            throw ValidationException::withMessages(['email' => 'El correo no corresponde al usuario seleccionado.']);
        }
        try {
            $authorized = Auth::getProvider()->retrieveById(Auth::id()) !== null;
        } catch (\Throwable) {
            abort(503);
        }
        abort_unless($authorized, 403);
        $lock = Cache::lock('user-invite:'.hash('sha256', mb_strtolower($user['email'])), 210);
        if (! $lock->get()) {
            return back()->withErrors(['email' => 'Ya hay un envío en curso para esta cuenta.']);
        }
        try {
            $cooldown = 'activation-resend:'.$user['_id'];
            if (Cache::has($cooldown)) {
                return back()->withErrors(['email' => 'Espera cinco minutos antes de volver a reenviar a esta cuenta.']);
            }
            Cache::put($cooldown, true, 300);
            Audit::record('activation_resend_requested', $id);
            try {
                $administration->resendActivation(Auth::id(), (string) $user['_id'], $user['email'], (int) $input['days']);
            } catch (\Throwable $error) {
                Audit::record('activation_resend_unconfirmed', $id);

                return back()->withInput()->withErrors(['email' => $error instanceof AdministrationFailure ? $error->getMessage() : 'No se pudo confirmar el reenvío. Revisa Overleaf antes de reintentar.']);
            }
            Audit::record('activation_resend_confirmed', $id);

            return redirect()->route('users.activations')->with('status', 'Overleaf confirmó el envío del enlace a '.$user['email'].'. Vigencia: '.$input['days'].' días.');
        } finally {
            $lock->release();
        }
    }
}
