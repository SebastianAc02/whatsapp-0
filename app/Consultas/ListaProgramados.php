<?php

namespace App\Consultas;

use App\Enums\EstadoProgramado;
use App\Models\Programado;

class ListaProgramados
{
    /** @return array<string, mixed> */
    public function datos(string $estado): array
    {
        $pendientes = [EstadoProgramado::Programado->value, EstadoProgramado::FaltaDato->value];

        return [
            'filtro' => $estado,
            'programados' => Programado::with(['contacto.cuenta', 'regla', 'plantilla', 'campana'])
                ->when($estado === '', fn ($q) => $q->whereIn('estado', $pendientes))
                ->when($estado !== '' && $estado !== 'todos', fn ($q) => $q->where('estado', $estado))
                ->orderByRaw('case when estado in (?, ?) then 0 else 1 end', $pendientes)
                ->orderBy('sale_a')
                ->limit(200)
                ->get()
                ->map(fn (Programado $p) => [
                    'id' => $p->id, 'texto' => $p->texto, 'estado' => $p->estado->value, 'motivo' => $p->motivo,
                    'sale_a' => $p->sale_a->toIso8601String(), 'intentos' => $p->intentos,
                    'regla' => $p->regla?->evento, 'plantilla' => $p->plantilla?->nombre, 'campana' => $p->campana?->nombre,
                    'contacto' => ['id' => $p->contacto->id, 'nombre' => $p->contacto->nombre, 'cuenta' => $p->contacto->cuenta->nombre],
                ]),
        ];
    }
}
