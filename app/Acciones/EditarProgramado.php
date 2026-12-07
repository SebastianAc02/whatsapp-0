<?php

namespace App\Acciones;

use App\Enums\EstadoProgramado;
use App\Models\Bitacora;
use App\Models\Programado;
use Carbon\CarbonImmutable;

class EditarProgramado
{
    /** Cambia texto u hora. Completar un FaltaDato lo deja Programado. */
    public function handle(Programado $p, string $texto, ?CarbonImmutable $saleA = null): bool
    {
        if (! $p->estado->puedePasarA(EstadoProgramado::Programado)) {
            return false;
        }
        $p->texto = $texto;
        if ($saleA !== null) {
            $p->sale_a = $saleA->setTimezone(config('app.timezone'));
        }
        $p->pasarA(EstadoProgramado::Programado);
        Bitacora::anotar('programado_editado', ['espacio_id' => $p->espacio_id, 'contacto_id' => $p->contacto_id], ['programado_id' => $p->id, 'regla_id' => $p->regla_id]);

        return true;
    }

    public function frenar(Programado $p): bool
    {
        if (! $p->pasarA(EstadoProgramado::Frenado, 'vendedor')) {
            return false;
        }
        Bitacora::anotar('programado_frenado', ['espacio_id' => $p->espacio_id, 'contacto_id' => $p->contacto_id], ['programado_id' => $p->id, 'regla_id' => $p->regla_id]);

        return true;
    }
}
