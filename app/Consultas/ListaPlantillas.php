<?php

namespace App\Consultas;

use App\Dominio\PlantillaRedactor;
use App\Dominio\PlantillasBase;
use App\Models\Contacto;
use App\Models\Plantilla;

/**
 * Las plantillas vigentes con su vista previa ya llenada: con un contacto real que tenga todos los datos,
 * o con uno de ejemplo si todavía no hay ninguno así. El dueño nunca ve una variable sin llenar.
 */
class ListaPlantillas
{
    /** @return array<string, mixed> */
    public function datos(): array
    {
        $ejemplo = Contacto::with('cuenta')->whereNotNull('saludo')
            ->whereHas('cuenta', fn ($q) => $q->whereNotNull('ciudad')->whereNotNull('departamento'))
            ->orderBy('id')->first() ?? PlantillasBase::contactoDeEjemplo();
        $versiones = Plantilla::query()->selectRaw('nombre, count(*) as total')->groupBy('nombre')->pluck('total', 'nombre');

        return [
            'ejemplo' => self::datosDe($ejemplo),
            'plantillas' => Plantilla::where('activa', true)->orderBy('id')->get()->map(fn (Plantilla $p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'texto' => $p->texto,
                'version' => $p->version,
                'versiones' => (int) ($versiones[$p->nombre] ?? 1),
                'vista_previa' => PlantillaRedactor::redactar($p, $ejemplo),
            ]),
        ];
    }

    /** @return array{nombre: string|null, empresa: string, ciudad: string|null, departamento: string|null} */
    public static function datosDe(Contacto $c): array
    {
        return ['nombre' => $c->saludo, 'empresa' => $c->cuenta->nombre, 'ciudad' => $c->cuenta->ciudad, 'departamento' => $c->cuenta->departamento];
    }
}
