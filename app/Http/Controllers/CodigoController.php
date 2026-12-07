<?php

namespace App\Http\Controllers;

use App\Acciones\CodigoDeEntrada;
use App\Http\Requests\CodigoRequest;
use App\Models\Espacio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CodigoController extends Controller
{
    public function store(Request $request, CodigoDeEntrada $codigo): RedirectResponse
    {
        $codigo->enviar(Espacio::findOrFail($request->session()->get('conectando_id')));
        $request->session()->put('codigo_enviado', true);

        return redirect('/conectar/estado');
    }

    public function validar(CodigoRequest $request, CodigoDeEntrada $codigo): RedirectResponse
    {
        $espacio = Espacio::findOrFail($request->session()->get('conectando_id'));
        if (! $codigo->validar($espacio, (string) $request->validated('codigo'))) {
            return redirect('/conectar/estado')->withErrors(['codigo' => 'El código no sirve: está mal, venció o ya usaste los 5 intentos.']);
        }

        return ConexionController::entrar($request, $espacio);
    }
}
