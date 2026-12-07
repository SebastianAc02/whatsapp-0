<?php

namespace App\Http\Controllers;

use App\Acciones\CambiarEstadoCuenta;
use App\Http\Requests\EstadoCuentaRequest;
use App\Models\Cuenta;
use Illuminate\Http\RedirectResponse;

class CuentaController extends Controller
{
    public function estado(EstadoCuentaRequest $request, Cuenta $cuenta, CambiarEstadoCuenta $cambiar): RedirectResponse
    {
        $cambiar->handle($cuenta, $request->estado());

        return back()->with('ok', "La cuenta {$cuenta->nombre} quedó en {$request->estado()->etiqueta()}.");
    }
}
