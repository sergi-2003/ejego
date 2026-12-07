
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ConductorSolicitudController;
use App\Http\Controllers\Admin\SancionConductorController;

Route::prefix('admin')->name('admin.')->group(function () {

    // Inicio de sesión
    Route::get('/login', [AdminAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AdminAuthController::class, 'login'])
        ->name('login.submit');

    // Cerrar sesión
    Route::post('/logout', [AdminAuthController::class, 'logout'])
        ->name('logout');

    // Dashboard
    Route::get('/', [AdminDashboardController::class, 'index'])
        ->name('dashboard');

    // Solicitudes de conductores
    Route::get('/conductores', [ConductorSolicitudController::class, 'index'])
        ->name('conductores.index');

    // Detalle de conductor
    Route::get('/conductores/{id}', [ConductorSolicitudController::class, 'show'])
        ->name('conductores.show');

    // Visualizar documentos privados
    Route::get('/documentos/{id}/ver', [
        ConductorSolicitudController::class,
        'verDocumento'
    ])->name('documentos.ver');

    Route::post('/documentos/{id}/aprobar', [
    ConductorSolicitudController::class,
    'aprobarDocumento'
])->name('documentos.aprobar');

Route::post(
    '/documentos/{id}/denegar',
    [ConductorSolicitudController::class, 'denegarDocumento']
)->name('documentos.denegar');

Route::post(
    '/conductores/{id}/aprobar',
    [ConductorSolicitudController::class, 'aprobarConductor']
)->name('conductores.aprobar');

// Aprobar todos los documentos de un conductor
Route::post(
    '/conductores/{usuarioId}/documentos/aprobar-todos',
    [ConductorSolicitudController::class, 'aprobarTodosDocumentos']
)->name('documentos.aprobarTodos');

// Rechazar todos los documentos de un conductor
Route::post(
    '/conductores/{usuarioId}/documentos/denegar-todos',
    [ConductorSolicitudController::class, 'denegarTodosDocumentos']
)->name('documentos.denegarTodos');

Route::post(
    '/admin/conductores/documentos/{id}/denegar',
    [ConductorSolicitudController::class, 'denegarDocumento']
)->name('admin.conductores.documentos.denegar');

// Administración de sanciones de conductores
Route::get('/sanciones', [
    SancionConductorController::class,
    'index'
])->name('sanciones.index');

Route::post('/sanciones', [
    SancionConductorController::class,
    'store'
])->name('sanciones.store');

Route::patch('/sanciones/{id}/revocar', [
    SancionConductorController::class,
    'revocar'
])->name('sanciones.revocar');


});
