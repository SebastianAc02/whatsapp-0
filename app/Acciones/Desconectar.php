<?php

namespace App\Acciones;

use App\Models\Bitacora;
use App\Models\Espacio;
use App\WhatsApp\WhatsAppGateway;

/**
 * Desconecta el WhatsApp: logout y borrado de la instancia en Evolution, para que no quede ninguna sesión viva.
 * Con $borrar, además borra todo lo guardado (la misma acción de Mis datos). Sin él, los datos quedan para cuando vuelva.
 */
class Desconectar
{
    public function __construct(private WhatsAppGateway $gateway, private MisDatos $datos) {}

    public function handle(Espacio $e, bool $borrar): void
    {
        if ($borrar) {
            $this->datos->borrar($e);

            return;
        }
        $this->gateway->cerrar($e);
        $e->update(['conectado' => false]);
        Bitacora::anotar('desconectado', ['espacio_id' => $e->id]);
    }
}
