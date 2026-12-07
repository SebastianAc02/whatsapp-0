<?php

namespace App\Http\Controllers\Api;

use App\Acciones\RecibirEvento;
use App\Http\Controllers\Controller;
use App\Http\Requests\EventoApiRequest;
use Illuminate\Http\JsonResponse;

class EventoController extends Controller
{
    public function __invoke(EventoApiRequest $request, RecibirEvento $recibir): JsonResponse
    {
        $d = $request->validated();
        $evento = $recibir->handle($d['evento'], $d['telefono'], $d['fuente'], $d['id_externo'] ?? null);

        return response()->json(['resultado' => $evento->resultado], 202);
    }
}
