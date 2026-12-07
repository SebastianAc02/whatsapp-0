<?php

namespace App\Consultas;

use App\Dominio\FilasLista;
use App\Enums\Direccion;
use App\Enums\EstadoProgramado;
use App\Models\Campana;
use App\Models\CampanaContacto;
use App\Models\Toque;

/**
 * La lista del día como pantalla de trabajo: una fila por persona con lo que le pasó.
 * Estados: pendiente (tiene botón), sale (programado, con "Deshacer" mientras no salga), enviado, respondio,
 * falta_dato (no sale porque falta algo que pide el texto), fallido o cancelado.
 */
class FilasDeLista
{
    /** @return array<string, mixed> */
    public function datos(Campana $c): array
    {
        $c->load(['contactos.contacto.cuenta', 'contactos.programado']);
        $desde = $c->created_at;
        $respondieron = Toque::whereIn('contacto_id', $c->contactos->pluck('contacto_id'))
            ->where('direccion', Direccion::Entra)->where('enviado_en', '>=', $desde)
            ->pluck('contacto_id')->flip();

        return [
            'lista' => (new ResultadoCampana)->resumen($c),
            'boton' => $c->tipo->evento() === null ? null : ['evento' => $c->tipo->evento()],
            'filas' => $c->contactos->sortBy('orden')->values()->map(function (CampanaContacto $f) use ($respondieron) {
                $p = $f->programado;

                return [
                    'id' => $f->id,
                    'contacto_id' => $f->contacto_id,
                    'nombre' => $f->contacto->nombre,
                    'saludo' => $f->contacto->saludo,
                    'empresa' => FilasLista::empresa($f->contacto),
                    'telefono' => $f->contacto->telefono,
                    'estado' => $this->estado($f, isset($respondieron[$f->contacto_id])),
                    'sale_a' => $p?->sale_a->toIso8601String(),
                    'enviado_en' => $f->enviado_en?->toIso8601String(),
                    'motivo' => $p?->estado === EstadoProgramado::FaltaDato ? $p->motivo : null,
                    'numero' => $f->dioNumero() ? $f->numero : null,
                ];
            }),
        ];
    }

    private function estado(CampanaContacto $f, bool $respondio): string
    {
        if ($respondio) {
            return 'respondio';
        }
        if ($f->enviado_en !== null) {
            return 'enviado';
        }

        return match ($f->programado?->estado) {
            null => 'pendiente',
            EstadoProgramado::Programado => 'sale',
            EstadoProgramado::FaltaDato => 'falta_dato',
            EstadoProgramado::Fallido => 'fallido',
            default => 'cancelado',
        };
    }
}
