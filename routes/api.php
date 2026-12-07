<?php

use App\Http\Controllers\Api\EventoController;
use App\Http\Middleware\TokenDeEspacio;
use Illuminate\Support\Facades\Route;

Route::post('/eventos', EventoController::class)->middleware([TokenDeEspacio::class, 'throttle:120,1']);
