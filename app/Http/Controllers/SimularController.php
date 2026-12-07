<?php

namespace App\Http\Controllers;

use App\Acciones\RecibirMensaje;
use App\Http\Requests\SimularRequest;
use App\Models\Contacto;
use App\Models\Espacio;
use App\WhatsApp\MensajeEntrante;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

/**
 * Solo con WHATSAPP_GATEWAY=fake: simula que el contacto respondió, por la misma acción del webhook.
 */
class SimularController extends Controller
{
    public function __invoke(SimularRequest $request, Contacto $contacto, RecibirMensaje $recibir): RedirectResponse
    {
        $espacio = Espacio::actual() ?? abort(404);
        $recibir->handle($espacio, new MensajeEntrante($espacio->instancia, $contacto->telefono, false, (string) $request->validated('texto'), 'SIM'.Str::random(16), CarbonImmutable::now()));

        return back()->with('ok', 'Respuesta simulada registrada.');
    }
}
