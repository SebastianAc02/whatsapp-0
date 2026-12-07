<?php

namespace App\Consultas;

use App\Models\EventoRecibido;
use App\Models\Plantilla;
use App\Models\Regla;

class ListaReglas
{
    /** @return array<string, mixed> */
    public function datos(): array
    {
        return [
            'reglas' => Regla::with('plantilla')->orderBy('evento')->get()->map(fn (Regla $r) => [
                'id' => $r->id, 'evento' => $r->evento, 'plantilla_id' => $r->plantilla_id,
                'plantilla' => $r->plantilla === null ? null : "{$r->plantilla->nombre} v{$r->plantilla->version}",
                'demora_minutos' => $r->demora_minutos, 'activa' => $r->activa,
            ]),
            'plantillas' => Plantilla::where('activa', true)->orderBy('nombre')->get(['id', 'nombre', 'version']),
            'eventos' => EventoRecibido::with('contacto')->latest()->latest('id')->limit(30)->get()->map(fn (EventoRecibido $e) => [
                'id' => $e->id, 'evento' => $e->evento, 'fuente' => $e->fuente, 'resultado' => $e->resultado,
                'contacto' => $e->contacto?->nombre, 'contacto_id' => $e->contacto_id, 'en' => $e->created_at?->toIso8601String(),
            ]),
        ];
    }
}
