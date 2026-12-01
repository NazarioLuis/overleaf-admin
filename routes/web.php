<?php

use App\Http\Controllers\ActivationController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InvitationImportController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\ProjectDeletionController;
use App\Http\Controllers\UserAdministrationController;
use App\Http\Controllers\UserInvitationController;
use Illuminate\Support\Facades\Route;

Route::get('/up', HealthController::class)->withoutMiddleware('web');
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
Route::middleware('overleaf.admin')->group(function () {
    Route::get('/', [ManagerController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/usuarios', [ManagerController::class, 'users'])->name('users');
    Route::get('/usuarios/activaciones', [ActivationController::class, 'index'])->name('users.activations');
    Route::get('/usuarios/{id}/reenviar-activacion', [ActivationController::class, 'confirm'])->where('id', '[a-fA-F0-9]{24}')->name('users.activation.confirm');
    Route::post('/usuarios/{id}/reenviar-activacion', [ActivationController::class, 'resend'])->where('id', '[a-fA-F0-9]{24}')->middleware('throttle:user-invitations')->name('users.activation.resend');
    Route::get('/usuarios/invitar', [UserInvitationController::class, 'create'])->name('users.invite');
    Route::post('/usuarios/invitar', [UserInvitationController::class, 'store'])->middleware('throttle:user-invitations')->name('users.invite.store');
    Route::get('/usuarios/importar', [InvitationImportController::class, 'create'])->name('users.import');
    Route::post('/usuarios/importar/programacion', [InvitationImportController::class, 'configure'])->middleware('throttle:exports')->name('users.import.configure');
    Route::get('/usuarios/importar/resultados', [InvitationImportController::class, 'scheduled'])->name('users.import.scheduled');
    Route::post('/usuarios/importar', [InvitationImportController::class, 'preview'])->middleware('throttle:exports')->name('users.import.preview');
    Route::get('/usuarios/importar/{batch}', [InvitationImportController::class, 'show'])->whereUuid('batch')->name('users.import.show');
    Route::post('/usuarios/importar/{batch}/{index}', [InvitationImportController::class, 'send'])->whereUuid('batch')->whereNumber('index')->middleware('throttle:import-invitations')->name('users.import.send');
    Route::get('/usuarios/sugerencias', [ManagerController::class, 'userSuggestions'])->middleware('throttle:user-suggestions')->name('users.suggestions');
    Route::get('/usuarios/exportar/{format}', ExportController::class)->whereIn('format', ['csv', 'xlsx'])->middleware('throttle:exports')->name('users.export');
    Route::get('/usuarios/{id}', [ManagerController::class, 'user'])->where('id', '[a-fA-F0-9]{24}')->name('users.show');
    Route::get('/usuarios/{id}/administrar/{action}', [UserAdministrationController::class, 'confirm'])->where('id', '[a-fA-F0-9]{24}')->whereIn('action', ['delete', 'suspend', 'resume'])->name('users.admin.confirm');
    Route::post('/usuarios/{id}/administrar/{action}', [UserAdministrationController::class, 'execute'])->where('id', '[a-fA-F0-9]{24}')->whereIn('action', ['delete', 'suspend', 'resume'])->middleware('throttle:user-administration')->name('users.admin.execute');
    Route::get('/proyectos', [ManagerController::class, 'projects'])->name('projects');
    Route::get('/proyectos/{id}', [ManagerController::class, 'project'])->where('id', '[a-fA-F0-9]{24}')->name('projects.show');
    Route::get('/proyectos/{id}/eliminar', [ProjectDeletionController::class, 'confirm'])->where('id', '[a-fA-F0-9]{24}')->name('projects.delete');
    Route::delete('/proyectos/{id}', [ProjectDeletionController::class, 'destroy'])->where('id', '[a-fA-F0-9]{24}')->middleware('throttle:project-deletion')->name('projects.destroy');
    Route::get('/auditoria', [ManagerController::class, 'audit'])->name('audit');
});
