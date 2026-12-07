<?php

namespace App\Http\Controllers;

use App\Acciones\EnviarWhatsApp;
use App\Acciones\ProgramarMensaje;
use App\Enums\Origen;
use App\Http\Requests\MensajeRequest;
use App\Models\Contacto;
use App\Models\Espacio;
use Illuminate\Http\RedirectResponse;

class MensajeController extends Controller
{
    public function store(MensajeRequest $request, Contacto $contacto, EnviarWhatsApp $enviar, ProgramarMensaje $programar): RedirectResponse
    {
        $texto = (string) $request->validated('texto');
        $saleA = $request->saleA(Espacio::actual()->zona_horaria ?? 'America/Bogota');
        if ($saleA !== null) {
            $programar->handle($contacto, $texto, $saleA, $request->plantilla());

            return back()->with('ok', 'Mensaje programado.');
        }
        $enviar->handle($contacto, $texto, Origen::Manual, $request->plantilla());

        return back()->with('ok', 'Mensaje enviado.');
    }
}
