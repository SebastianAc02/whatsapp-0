<?php

namespace App\Http\Controllers;

use App\Acciones\RecibirEvento;
use App\Http\Requests\DispararEventoRequest;
use App\Models\Contacto;
use Illuminate\Http\RedirectResponse;

class EventoController extends Controller
{
    /** Botón "Disparar evento" de la ficha: prueba una regla antes de conectar nada. */
    public function store(DispararEventoRequest $request, Contacto $contacto, RecibirEvento $recibir): RedirectResponse
    {
        $evento = $recibir->handle((string) $request->validated('evento'), $contacto->telefono, 'manual');

        return back()->with('ok', "Evento recibido: {$evento->resultado}.");
    }
}
