<?php

namespace App\Http\Controllers;

use App\Acciones\RecibirMensaje;
use App\Models\Espacio;
use App\WhatsApp\EstadoConexion;
use App\WhatsApp\WhatsAppGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;

class WebhookController extends Controller
{
    public function __invoke(Request $request, string $instancia, WhatsAppGateway $gateway, RecibirMensaje $recibir): JsonResponse
    {
        $espacio = Espacio::firstWhere('instancia', $instancia);
        abort_if($espacio === null || ! hash_equals($espacio->webhook_secret, (string) $request->header('X-Webhook-Secret')), 401);
        Context::add('espacio_id', $espacio->id);

        $estado = $gateway->leerConexion($request->all());
        if ($estado !== null) {
            $espacio->update(['conectado' => $estado === EstadoConexion::Conectado]);
        }
        $mensaje = $gateway->leerWebhook($request->all());

        return response()->json(['registrado' => $mensaje !== null && $recibir->handle($espacio, $mensaje)]);
    }
}
