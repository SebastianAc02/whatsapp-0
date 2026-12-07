<?php

namespace App\Http\Controllers;

use App\Models\Espacio;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Solo en APP_ENV=local: entra al espacio de prueba sin escanear un QR.
 */
class EntradaLocalController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(app()->environment('local'), 404);
        $espacio = Espacio::firstWhere('numero', DatabaseSeeder::NUMERO_PRUEBA);
        abort_if($espacio === null, 404, 'Corre php artisan db:seed primero.');

        return ConexionController::entrar($request, $espacio);
    }
}
