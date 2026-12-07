<?php

namespace App\Acciones;

use App\Dominio\NumeroCelular;
use App\Enums\EstadoCampana;
use App\Enums\EstadoProgramado;
use App\Enums\TipoLista;
use App\Models\Bitacora;
use App\Models\Campana;
use App\Models\CampanaContacto;
use App\Models\Programado;
use App\Models\Toque;
use Carbon\CarbonImmutable;

/**
 * Pausar, reanudar y cancelar una campaña, y lo que pasa después de cada envío:
 * el resto se reprograma desde ahora con su intervalo al azar, y 5 envíos fallidos seguidos la pausan sola.
 */
class ControlCampana
{
    public function pausar(Campana $c, ?string $motivo = null): bool
    {
        if ($c->estado !== EstadoCampana::Activa) {
            return false;
        }
        $c->update(['estado' => EstadoCampana::Pausada, 'motivo_pausa' => $motivo]);
        Bitacora::anotar('campana_pausada', ['espacio_id' => $c->espacio_id], ['campana_id' => $c->id, 'motivo' => $motivo]);

        return true;
    }

    public function reanudar(Campana $c): bool
    {
        if ($c->estado !== EstadoCampana::Pausada) {
            return false;
        }
        $c->update(['estado' => EstadoCampana::Activa, 'motivo_pausa' => null, 'fallas_seguidas' => 0]);
        CrearCampana::reprogramar($c, CarbonImmutable::now(), true);
        Bitacora::anotar('campana_reanudada', ['espacio_id' => $c->espacio_id], ['campana_id' => $c->id]);

        return true;
    }

    public function cancelar(Campana $c): bool
    {
        if ($c->estado === EstadoCampana::Cancelada) {
            return false;
        }
        $c->update(['estado' => EstadoCampana::Cancelada]);
        $cancelados = Programado::where('campana_id', $c->id)
            ->whereIn('estado', [EstadoProgramado::Programado, EstadoProgramado::FaltaDato])
            ->update(['estado' => EstadoProgramado::Cancelado, 'motivo' => 'campana_cancelada']);
        Bitacora::anotar('campana_cancelada', ['espacio_id' => $c->espacio_id], ['campana_id' => $c->id, 'cancelados' => $cancelados]);

        return true;
    }

    /**
     * Después de intentar un envío de campaña. Solo actúa cuando el envío terminó (enviado o fallido).
     */
    public function trasEnvio(Programado $p, ?Toque $toque): void
    {
        $c = Campana::find($p->campana_id);
        if ($c === null) {
            return;
        }

        if ($p->estado === EstadoProgramado::Enviado) {
            CampanaContacto::where('programado_id', $p->id)->update(['enviado_en' => $toque !== null ? $toque->enviado_en : now()]);
            $c->update(['fallas_seguidas' => 0]);
        } elseif ($p->estado === EstadoProgramado::Fallido) {
            $c->update(['fallas_seguidas' => $c->fallas_seguidas + 1]);
            if ($c->fallas_seguidas >= Campana::FALLAS_PARA_PAUSAR) {
                $this->pausar($c, 'fallas');

                return;
            }
        } else {
            return;
        }

        if ($c->estado === EstadoCampana::Activa && $c->tipo === TipoLista::Pbx) {
            CrearCampana::reprogramar($c, CarbonImmutable::now(), false);
        }
    }

    /**
     * "Deshacer" del botón de una fila: si el mensaje todavía no salió, se cancela y la fila vuelve a quedar con su botón.
     */
    public function deshacer(CampanaContacto $cc): bool
    {
        $p = $cc->programado_id === null ? null : Programado::find($cc->programado_id);
        if ($p === null || ! $p->estado->pendiente()) {
            return false;
        }
        $p->pasarA(EstadoProgramado::Cancelado, 'deshecho');
        $cc->update(['programado_id' => null]);
        Bitacora::anotar('lista_deshecho', ['espacio_id' => $cc->espacio_id, 'contacto_id' => $cc->contacto_id], ['campana_id' => $cc->campana_id]);

        return true;
    }

    /**
     * Al llegar un mensaje del contacto: si respondió a una campaña y trae un celular, se guarda el número.
     */
    public static function detectarNumero(int $contactoId, ?string $texto, CarbonImmutable $en): void
    {
        $numero = NumeroCelular::detectar($texto);
        if ($numero === null) {
            return;
        }
        CampanaContacto::withoutGlobalScopes()->where('contacto_id', $contactoId)
            ->whereNotNull('enviado_en')->where('enviado_en', '<=', $en)->whereNull('numero')
            ->update(['numero' => $numero]);
    }

    /** Corrección manual del dueño: manda sobre la detección. */
    public function marcarNumero(CampanaContacto $cc, bool $dio, ?string $numero): void
    {
        $cc->dio_numero = $dio;
        if ($dio && $numero !== null && $numero !== '') {
            $cc->numero = NumeroCelular::detectar($numero) ?? preg_replace('/\D/', '', $numero);
        }
        $cc->save();
        Bitacora::anotar('campana_numero_corregido', ['espacio_id' => $cc->espacio_id, 'contacto_id' => $cc->contacto_id], ['campana_id' => $cc->campana_id, 'dio' => $dio]);
    }
}
