<?php

namespace App\Acciones;

use App\Models\Bitacora;
use App\Models\Espacio;
use App\WhatsApp\WhatsAppGateway;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Manda un mensaje de prueba por el gateway. No se guarda en ninguna tabla de mensajes:
 * solo queda una fila de bitácora "prueba_conexion" sin número ni texto.
 * Devuelve la hora en que salió, o el error en palabras simples.
 */
class ProbarConexion
{
    public function __construct(private WhatsAppGateway $gateway) {}

    /** @return array{ok: bool, mensaje: string} */
    public function handle(Espacio $e, string $telefono, string $texto): array
    {
        try {
            $this->gateway->enviar($e, $telefono, $texto);
        } catch (Throwable) {
            Bitacora::anotar('prueba_conexion', ['espacio_id' => $e->id], ['ok' => false]);

            return ['ok' => false, 'mensaje' => 'No salió. Revisa que el celular tenga internet y que WhatsApp siga vinculado en Conexión, y vuelve a intentar.'];
        }
        Bitacora::anotar('prueba_conexion', ['espacio_id' => $e->id], ['ok' => true]);
        $hora = CarbonImmutable::now()->setTimezone($e->zona_horaria)->format('H:i');

        return ['ok' => true, 'mensaje' => "Salió a las {$hora}. Revisa tu WhatsApp."];
    }

    public static function hecha(): bool
    {
        return Bitacora::where('tipo', 'prueba_conexion')->get(['detalle'])->contains(fn (Bitacora $b) => ($b->detalle['ok'] ?? false) === true);
    }
}
