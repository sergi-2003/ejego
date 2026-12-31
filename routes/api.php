<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ServicioController;
use App\Http\Controllers\Api\TarifaController;
use App\Http\Controllers\Api\ConductorController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use App\Http\Controllers\GeocodeController;
use App\Http\Controllers\Api\DispositivoFcmController;


// ==========================================
// AUTENTICACIÓN
// ==========================================

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);


// ==========================================
// USUARIO AUTENTICADO
// ==========================================

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// DISPOSITIVOS FCM
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dispositivos-fcm', [DispositivoFcmController::class, 'index']);
    Route::post('/dispositivos-fcm', [DispositivoFcmController::class, 'store']);
    Route::delete('/dispositivos-fcm', [DispositivoFcmController::class, 'destroy']);
});

// ==========================================
// RUTAS PROTEGIDAS DE EJEGO
// ==========================================

Route::middleware('auth:sanctum')->group(function () {

    // TARIFAS
    Route::post('/tarifas/cotizar', [
        TarifaController::class,
        'cotizar'
    ]);


    // SERVICIOS
    Route::get('/servicios', [
        ServicioController::class,
        'index'
    ]);

    Route::post('/servicios', [
        ServicioController::class,
        'store'
    ]);

    Route::get('/servicios/{servicio}', [
        ServicioController::class,
        'show'
    ]);

    Route::post('/servicios/{servicio}/cancelar', [
        ServicioController::class,
        'cancelar'
    ]);


    // PERFIL DEL CONDUCTOR
    Route::post('/conductor/perfil', [
        ConductorController::class,
        'registrarPerfil'
    ]);

    Route::get('/conductor/perfil', [
        ConductorController::class,
        'consultarPerfil'
    ]);


    // DOCUMENTOS DEL CONDUCTOR
    Route::post('/conductor/documentos', [
        ConductorController::class,
        'subirDocumento'
    ]);

    Route::get('/conductor/documentos', [
        ConductorController::class,
        'listarDocumentos'
    ]);

    Route::post('/conductor/documentos/{id}/corregir', [
        ConductorController::class,
        'corregirDocumento'
    ]);


    // CONEXIÓN DEL CONDUCTOR
    Route::post('/conductor/conectar', [
        ServicioController::class,
        'conectar'
    ]);

    Route::post('/conductor/desconectar', [
        ServicioController::class,
        'desconectar'
    ]);


    // OFERTAS DEL CONDUCTOR
    Route::get('/conductor/ofertas', [
        ServicioController::class,
        'ofertas'
    ]);

    Route::post('/ofertas/{oferta}/aceptar', [
        ServicioController::class,
        'aceptarOferta'
    ])->whereNumber('oferta');

    Route::post('/ofertas/{oferta}/rechazar', [
        ServicioController::class,
        'rechazarOferta'
    ])->whereNumber('oferta');


    // VEHÍCULO DEL CONDUCTOR
    Route::post('/conductor/vehiculo', [
        ConductorController::class,
        'registrarVehiculo'
    ]);

        Route::post('/servicios/{servicio}/iniciar', [
        ServicioController::class,
        'iniciar'
    ])->whereNumber('servicio');

    Route::post('/servicios/{servicio}/finalizar', [
        ServicioController::class,
        'finalizar'
    ])->whereNumber('servicio');


    // ==========================================
    // GOOGLE PLACES - GEOCODIFICACIÓN
    // ==========================================

    Route::get('/geocode/buscar', [
        GeocodeController::class,
        'buscar'
    ])->middleware('throttle:geo');

    Route::get('/geocode/detalle', [
        GeocodeController::class,
        'detalle'
    ])->middleware('throttle:geo-detalle');

});


// ==========================================
// WEBHOOK DE WHATSAPP - RUTAS PÚBLICAS
// ==========================================

// Meta utiliza GET para verificar el webhook.
Route::get('/webhook/whatsapp', [
    WhatsAppWebhookController::class,
    'verificar'
]);

// Meta utiliza POST para enviar mensajes y eventos.
Route::post('/webhook/whatsapp', [
    WhatsAppWebhookController::class,
    'recibir'
]);

Route::post('/servicios/{servicio}/llegue', [\App\Http\Controllers\Api\ServicioController::class, 'llegue'])->middleware('auth:sanctum')->whereNumber('servicio');
