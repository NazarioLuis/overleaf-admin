<?php

use App\Overleaf\AdministrationFailure;
use App\Overleaf\AdminPolicy;
use App\Overleaf\Reader;
use App\Overleaf\UserAdministration;
use App\Services\ScheduledInvitations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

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

Artisan::command('manager:check-ssh', function () {
    try {
        app(UserAdministration::class)->check();
    } catch (AdministrationFailure $error) {
        $this->error('['.$error->reason.'] '.$error->getMessage());

        return 1;
    } catch (Throwable) {
        $this->error('No se pudo completar la comprobación SSH.');

        return 1;
    }
    $this->info('SSH, Docker, módulos de Overleaf y consulta a MongoDB verificados. No se modificaron cuentas ni proyectos.');

    return 0;
})->purpose('Comprobar la integración SSH sin modificar cuentas ni proyectos');

Artisan::command('manager:sync-invitations', function () {
    $result = app(ScheduledInvitations::class)->run();
    $this->info('Verificadas: '.$result['checked'].'. Invitaciones enviadas: '.$result['sent'].'. Fallos: '.$result['failed'].'.');

    return $result['failed'] ? 1 : 0;
})->purpose('Verificar las planillas programadas y enviar invitaciones pendientes');

Schedule::command('manager:sync-invitations')->everyMinute()->withoutOverlapping(30);
