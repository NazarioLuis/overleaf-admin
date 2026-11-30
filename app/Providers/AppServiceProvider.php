<?php

namespace App\Providers;

use App\Auth\OverleafUserProvider;
use App\Http\Middleware\RequireOverleafAdmin;
use App\Overleaf\MongoReader;
use App\Overleaf\Reader;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Reader::class, MongoReader::class);
    }

    public function boot(): void
    {
        Auth::provider('overleaf', fn ($app) => $app->make(OverleafUserProvider::class));
        Livewire::addPersistentMiddleware([RequireOverleafAdmin::class]);
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinutes(2, 5)->by('email:'.hash('sha256', mb_strtolower(trim((string) $request->input('email'))))),
        ]);
        RateLimiter::for('exports', fn (Request $request) => Limit::perMinute(3)->by((string) Auth::id()));
        RateLimiter::for('project-deletion', fn (Request $request) => Limit::perMinutes(2, 5)->by((string) Auth::id()));
        RateLimiter::for('user-administration', fn (Request $request) => Limit::perMinutes(2, 5)->by((string) Auth::id()));
        RateLimiter::for('user-suggestions', fn (Request $request) => Limit::perMinute(90)->by((string) Auth::id()));
        RateLimiter::for('user-invitations', fn (Request $request) => Limit::perMinute(5)->by((string) Auth::id()));
        RateLimiter::for('import-invitations', fn (Request $request) => Limit::perMinute(60)->by((string) Auth::id()));
    }
}
