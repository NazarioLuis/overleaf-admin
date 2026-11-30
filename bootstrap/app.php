<?php

use App\Http\Middleware\RequireOverleafAdmin;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use MongoDB\Driver\Exception\Exception;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['overleaf.admin' => RequireOverleafAdmin::class]);
        $middleware->trustProxies(at: array_filter(explode(',', env('TRUSTED_PROXIES', ''))), headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PREFIX);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->web(append: [SecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontReport([Exception::class]);
        $exceptions->render(function (Exception $e, Request $request) {
            return response()->view('errors.database', [], 503);
        });
    })->create();
