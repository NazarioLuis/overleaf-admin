<?php

namespace App\Http\Controllers;

use App\Overleaf\AdminPolicy;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login', ['ready' => app(AdminPolicy::class)->configured()]);
    }

    public function store(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|string|email|max:254', 'password' => 'required|string|max:72']);
        try {
            $success = Auth::attempt($credentials, false);
        } catch (\Throwable $e) {
            abort(503, 'No se pudo verificar el acceso con Overleaf.');
        }
        if (! $success) {
            Audit::record('login_failed');

            return back()->withErrors(['email' => 'Credenciales incorrectas o acceso administrativo no autorizado.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        Audit::record('login');

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request)
    {
        Audit::record('logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
