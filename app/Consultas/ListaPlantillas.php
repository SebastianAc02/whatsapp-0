<?php

namespace App\Consultas;

use App\Dominio\PlantillaRedactor;
use App\Models\Contacto;
use App\Models\Plantilla;

class ListaPlantillas
{
    /** @return array<string, mixed> */
    public function datos(): array
    {
        $ejemplo = Contacto::with('cuenta')->orderBy('id')->first();
        $versiones = Plantilla::query()->selectRaw('nombre, count(*) as total')->groupBy('nombre')->pluck('total', 'nombre');

        return [
            'ejemplo' => $ejemplo?->nombre,
            'plantillas' => Plantilla::where('activa', true)->orderBy('nombre')->get()->map(fn (Plantilla $p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'texto' => $p->texto,
                'version' => $p->version,
                'versiones' => (int) ($versiones[$p->nombre] ?? 1),
                'vista_previa' => $ejemplo === null ? null : PlantillaRedactor::redactar($p, $ejemplo),
                'faltantes' => $ejemplo === null ? [] : PlantillaRedactor::faltantes($p, $ejemplo),
            ]),
        ];
    }
}
