<?php

namespace App\Acciones;

use App\Models\Espacio;
use App\WhatsApp\EstadoConexion;
use App\WhatsApp\WhatsAppGateway;

/**
 * Decide si un número entra por QR (nuevo o desconectado) o por código al chat propio (ya conectado).
 */
class Conectar
{
    public function __construct(private WhatsAppGateway $gateway) {}

    /**
     * @return array{espacio: Espacio, requiereCodigo: bool}
     */
    public function iniciar(string $numero): array
    {
        $espacio = Espacio::firstWhere('numero', $numero) ?? Espacio::nuevo($numero);

        return ['espacio' => $espacio, 'requiereCodigo' => $espacio->conectado];
    }

    /**
     * Devuelve null si ya quedó conectado; si no, el QR para escanear.
     */
    public function comprobar(Espacio $espacio): ?string
    {
        if ($this->gateway->estadoConexion($espacio) === EstadoConexion::Conectado) {
            $espacio->update(['conectado' => true]);

            return null;
        }

        return $this->gateway->conectar($espacio);
    }
}
