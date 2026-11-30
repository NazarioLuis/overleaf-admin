<?php

use App\Overleaf\AdminPolicy;
use App\Overleaf\Reader;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('manager:check', function () {
    try {
        DB::connection('sqlite')->select('select 1');
        $count = app(Reader::class)->count('users');
    } catch (Throwable) {
        $this->error('No se pudo verificar SQLite o MongoDB. Revise configuración, red y permisos.');

        return 1;
    }
    $this->info('SQLite y MongoDB accesibles. Usuarios presentes: '.$count);
    if (! app(AdminPolicy::class)->configured()) {
        $this->error('Autenticación cerrada: falta verificar el acceso local y la versión compatible.');

        return 1;
    }
    $this->info('Perfil de autenticación local CE 6.3.4 habilitado por configuración revisada.');

    return 0;
})->purpose('Verificar conexiones y perfil de autenticación sin modificar MongoDB');
