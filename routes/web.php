<?php

use App\Http\Controllers\CampanaController;
use App\Http\Controllers\CodigoController;
use App\Http\Controllers\ConexionController;
use App\Http\Controllers\ContactoController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\EntradaLocalController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\ImportarController;
use App\Http\Controllers\InteligenciaController;
use App\Http\Controllers\MensajeController;
use App\Http\Controllers\MisDatosController;
use App\Http\Controllers\PlantillaController;
use App\Http\Controllers\ProgramadoController;
use App\Http\Controllers\ReglaController;
use App\Http\Controllers\SimularController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/contactos');

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/conectar', [ConexionController::class, 'store']);
    Route::post('/codigo', [CodigoController::class, 'store']);
    Route::post('/codigo/validar', [CodigoController::class, 'validar']);
});
Route::get('/conectar', [ConexionController::class, 'create']);
Route::get('/conectar/estado', [ConexionController::class, 'estado']);
Route::post('/webhook/{instancia}', WebhookController::class);
Route::post('/salir', [ConexionController::class, 'salir']);

// Entrada sin QR para probar en local. No existe fuera de APP_ENV=local.
if (app()->environment('local')) {
    Route::get('/entrar-local', EntradaLocalController::class);
}

Route::middleware('espacio')->group(function () {
    Route::get('/campanas', [CampanaController::class, 'index']);
    Route::post('/campanas', [CampanaController::class, 'store']);
    Route::get('/campanas/ejemplo.csv', [CampanaController::class, 'ejemplo']);
    Route::get('/campanas/{campana}', [CampanaController::class, 'show'])->whereNumber('campana');
    Route::post('/campanas/{campana}/pausar', [CampanaController::class, 'pausar']);
    Route::post('/campanas/{campana}/reanudar', [CampanaController::class, 'reanudar']);
    Route::post('/campanas/{campana}/cancelar', [CampanaController::class, 'cancelar']);
    Route::post('/campanas/contactos/{campanaContacto}/numero', [CampanaController::class, 'numero']);
    Route::get('/contactos', [ContactoController::class, 'index']);
    Route::post('/contactos', [ContactoController::class, 'store']);
    Route::post('/contactos/importar', ImportarController::class);
    Route::get('/contactos/ejemplo.csv', [ContactoController::class, 'ejemplo']);
    Route::get('/contactos/{contacto}', [ContactoController::class, 'show'])->whereNumber('contacto');
    Route::post('/contactos/{contacto}/mensajes', [MensajeController::class, 'store']);
    Route::post('/contactos/{contacto}/historial', [HistorialController::class, 'store']);
    Route::post('/contactos/{contacto}/eventos', [EventoController::class, 'store']);
    Route::get('/programados', [ProgramadoController::class, 'index']);
    Route::post('/programados/{programado}/frenar', [ProgramadoController::class, 'frenar']);
    Route::post('/programados/{programado}/mandar', [ProgramadoController::class, 'mandar']);
    Route::put('/programados/{programado}', [ProgramadoController::class, 'update']);
    Route::get('/conexion', [ConexionController::class, 'panel']);
    if (config('envios.gateway') === 'fake') {
        Route::post('/contactos/{contacto}/simular', SimularController::class);
    }
    Route::get('/mis-datos', [MisDatosController::class, 'show']);
    Route::get('/mis-datos/exportar', [MisDatosController::class, 'exportar']);
    Route::delete('/mis-datos', [MisDatosController::class, 'destroy']);
    Route::get('/inteligencia', InteligenciaController::class);
    Route::get('/reglas', [ReglaController::class, 'index']);
    Route::post('/reglas', [ReglaController::class, 'store']);
    Route::put('/reglas/{regla}', [ReglaController::class, 'update']);
    Route::get('/plantillas', [PlantillaController::class, 'index']);
    Route::post('/plantillas', [PlantillaController::class, 'store']);
    Route::put('/plantillas/{plantilla}', [PlantillaController::class, 'update']);
    Route::post('/cuentas/{cuenta}/estado', [CuentaController::class, 'estado']);
});
