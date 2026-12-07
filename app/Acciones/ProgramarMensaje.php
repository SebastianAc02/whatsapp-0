<?php

namespace App\Acciones;

use App\Enums\EstadoProgramado;
use App\Models\Bitacora;
use App\Models\Contacto;
use App\Models\Plantilla;
use App\Models\Programado;
use Carbon\CarbonImmutable;

class ProgramarMensaje
{
    public function handle(Contacto $c, string $texto, CarbonImmutable $saleA, ?Plantilla $p = null): Programado
    {
        $c->loadMissing('cuenta');
        $programado = Programado::create([
            'espacio_id' => $c->espacio_id,
            'contacto_id' => $c->id,
            'plantilla_id' => $p?->id,
            'texto' => $texto,
            'estado' => EstadoProgramado::Programado,
            'sale_a' => $saleA->setTimezone(config('app.timezone')),
            'ciclo' => $c->cuenta->ciclo,
        ]);
        Bitacora::anotar('programado_creado', ['espacio_id' => $c->espacio_id, 'contacto_id' => $c->id], ['programado_id' => $programado->id, 'manual' => true]);

        return $programado;
    }
}
