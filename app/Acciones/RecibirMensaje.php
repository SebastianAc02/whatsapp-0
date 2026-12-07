<?php

namespace App\Acciones;

use App\Enums\Direccion;
use App\Enums\EstadoProgramado;
use App\Enums\Origen;
use App\Models\Bitacora;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\Programado;
use App\Models\Toque;
use App\WhatsApp\MensajeEntrante;

/**
 * Registra un mensaje solo si el contacto está en la lista de trabajo.
 * El filtro va antes de cualquier escritura: de un número de fuera no queda ni el número ni el texto.
 */
class RecibirMensaje
{
    public function handle(Espacio $e, MensajeEntrante $m): bool
    {
        $contacto = $m->telefono === null ? null : Contacto::withoutGlobalScopes()
            ->where('espacio_id', $e->id)
            ->where('telefono', $m->telefono)
            ->first();

        if ($contacto === null) {
            Bitacora::anotar('mensaje_descartado', ['espacio_id' => $e->id], ['de_mi' => $m->deMi]);

            return false;
        }

        $toque = Toque::withoutGlobalScopes()->firstOrCreate(
            ['espacio_id' => $e->id, 'id_mensaje' => $m->idMensaje],
            [
                'contacto_id' => $contacto->id,
                'direccion' => $m->deMi ? Direccion::Sale : Direccion::Entra,
                'origen' => $m->deMi ? Origen::Celular : null,
                'texto' => $m->texto,
                'enviado_en' => $m->fecha,
            ],
        );

        if (! $toque->wasRecentlyCreated) {
            return false;
        }

        Bitacora::anotar($m->deMi ? 'mensaje_celular' : 'mensaje_recibido', ['espacio_id' => $e->id, 'contacto_id' => $contacto->id]);

        if (! $m->deMi) {
            ControlCampana::detectarNumero($contacto->id, $m->texto, $m->fecha);
            $cancelados = Programado::withoutGlobalScopes()->where('contacto_id', $contacto->id)
                ->whereIn('estado', [EstadoProgramado::Programado, EstadoProgramado::FaltaDato])
                ->update(['estado' => EstadoProgramado::Cancelado, 'motivo' => 'respondio']);
            if ($cancelados > 0) {
                Bitacora::anotar('programados_cancelados', ['espacio_id' => $e->id, 'contacto_id' => $contacto->id], ['cantidad' => $cancelados, 'motivo' => 'respondio']);
            }
        }

        return true;
    }
}
