<?php

namespace App\Consultas;

use App\Enums\Direccion;
use App\Enums\EstadoProgramado;
use App\Models\Contacto;
use App\Models\Toque;

/**
 * Lista de trabajo para la tabla de contactos: cuenta, último mensaje, programados pendientes
 * y mensajes del contacto que llegaron después del último saliente (sin responder).
 */
class ListaContactos
{
    /**
     * @param  array{q: string, estado: string}  $filtros
     * @return array<string, mixed>
     */
    public function paginar(array $filtros): array
    {
        return Contacto::query()
            ->with(['cuenta', 'ultimoToque'])
            ->withCount(['programados as pendientes' => fn ($q) => $q->whereIn('estado', [EstadoProgramado::Programado, EstadoProgramado::FaltaDato])])
            ->withCount(['toques as sin_responder' => fn ($q) => $q->where('direccion', Direccion::Entra)
                ->where('enviado_en', '>', fn ($s) => $s->from('toques as salientes')
                    ->selectRaw("coalesce(max(salientes.enviado_en), '1970-01-01 00:00:00')")
                    ->whereColumn('salientes.contacto_id', 'toques.contacto_id')
                    ->where('salientes.direccion', Direccion::Sale->value))])
            ->when($filtros['q'] !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nombre', 'like', "%{$filtros['q']}%")
                ->orWhere('telefono', 'like', "%{$filtros['q']}%")
                ->orWhereHas('cuenta', fn ($q) => $q->where('nombre', 'like', "%{$filtros['q']}%")->orWhere('ciudad', 'like', "%{$filtros['q']}%"))))
            ->when($filtros['estado'] !== '', fn ($q) => $q->whereHas('cuenta', fn ($q) => $q->where('estado', $filtros['estado'])))
            ->orderByDesc(Toque::select('enviado_en')->whereColumn('toques.contacto_id', 'contactos.id')->latest('enviado_en')->limit(1))
            ->orderBy('nombre')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (Contacto $c) => [
                'id' => $c->id,
                'nombre' => $c->nombre,
                'telefono' => $c->telefono,
                'iniciales' => $c->iniciales(),
                'cuenta' => ['id' => $c->cuenta->id, 'nombre' => $c->cuenta->nombre, 'ciudad' => $c->cuenta->ciudad, 'departamento' => $c->cuenta->departamento, 'estado' => $c->cuenta->estado->value],
                'ultimo' => $c->ultimoToque === null ? null : [
                    'texto' => $c->ultimoToque->texto,
                    'direccion' => $c->ultimoToque->direccion->value,
                    'en' => $c->ultimoToque->enviado_en->toIso8601String(),
                ],
                'pendientes' => (int) $c->getAttribute('pendientes'),
                'sin_responder' => (int) $c->getAttribute('sin_responder'),
            ])
            ->toArray();
    }
}
