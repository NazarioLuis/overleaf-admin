<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class RequireOverleafAdmin
{
    public function handle(Request $request, Closure $next)
    {
        // SessionGuard retrieves through the MongoDB provider on every request,
        // including Livewire updates and export endpoints.
        try {
            $user = Auth::user();
        } catch (\Throwable $e) {
            // Do not log connection strings or credentials from MongoDB exceptions.
            abort(503, 'No se pudo verificar la autorización con Overleaf.');
        }
        if (! $user) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
