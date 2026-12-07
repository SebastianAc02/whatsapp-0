<?php

namespace App\Consultas;

use App\Dominio\PlantillaRedactor;
use App\Enums\EstadoCuenta;
use App\Enums\EstadoProgramado;
use App\Models\CampanaContacto;
use App\Models\Contacto;
use App\Models\EventoRecibido;
use App\Models\Plantilla;
use App\Models\Programado;
use App\Models\Toque;

/**
 * Todo lo que muestra la ficha de un contacto, cargado de una vez (sin lazy loading).
 */
class FichaContacto
{
    /** @return array<string, mixed> */
    public function datos(Contacto $contacto): array
    {
        $contacto->load(['cuenta.contactos', 'toques' => fn ($q) => $q->with('plantilla')->orderBy('enviado_en')->orderBy('id'),
            'programados' => fn ($q) => $q->whereIn('estado', [EstadoProgramado::Programado, EstadoProgramado::FaltaDato])->with(['regla', 'plantilla'])->orderBy('sale_a'),
            'eventos' => fn ($q) => $q->latest()->latest('id')]);
        $cuenta = $contacto->cuenta;

        return [
            'contacto' => ['id' => $contacto->id, 'nombre' => $contacto->nombre, 'telefono' => $contacto->telefono, 'iniciales' => $contacto->iniciales()],
            'cuenta' => [
                'id' => $cuenta->id, 'nombre' => $cuenta->nombre, 'ciudad' => $cuenta->ciudad, 'departamento' => $cuenta->departamento,
                'estado' => $cuenta->estado->value, 'ciclo' => $cuenta->ciclo,
                'contactos' => $cuenta->contactos->where('id', '!=', $contacto->id)->map(fn (Contacto $c) => ['id' => $c->id, 'nombre' => $c->nombre, 'telefono' => $c->telefono])->values(),
            ],
            'toques' => $contacto->toques->map(fn (Toque $t) => [
                'id' => $t->id, 'direccion' => $t->direccion->value, 'texto' => $t->texto, 'origen' => $t->origen?->value,
                'plantilla' => $t->plantilla?->nombre, 'editado' => $t->editado, 'en' => $t->enviado_en->toIso8601String(),
            ])->values(),
            'programados' => $contacto->programados->map(fn (Programado $p) => [
                'id' => $p->id, 'texto' => $p->texto, 'estado' => $p->estado->value, 'sale_a' => $p->sale_a->toIso8601String(),
                'regla' => $p->regla?->evento, 'plantilla' => $p->plantilla?->nombre, 'intentos' => $p->intentos,
            ])->values(),
            'eventos' => $contacto->eventos->map(fn (EventoRecibido $e) => [
                'id' => $e->id, 'evento' => $e->evento, 'fuente' => $e->fuente, 'resultado' => $e->resultado, 'en' => $e->created_at?->toIso8601String(),
            ])->values(),
            'plantillas' => Plantilla::where('activa', true)->orderBy('nombre')->get()->map(fn (Plantilla $p) => [
                'id' => $p->id, 'nombre' => $p->nombre, 'version' => $p->version,
                'redactado' => PlantillaRedactor::redactar($p, $contacto), 'faltantes' => PlantillaRedactor::faltantes($p, $contacto),
            ]),
            'campanas' => CampanaContacto::where('contacto_id', $contacto->id)->with(['campana', 'programado'])->latest('id')->get()->map(fn (CampanaContacto $cc) => [
                'id' => $cc->id, 'campana_id' => $cc->campana_id, 'nombre' => $cc->campana->nombre, 'variante' => $cc->variante,
                'estado' => $cc->programado->estado->value ?? 'cancelado', 'numero' => $cc->numero, 'dio_numero' => $cc->dioNumero(),
                'manual' => $cc->dio_numero !== null,
            ]),
            'estados' => collect(EstadoCuenta::cases())->map(fn (EstadoCuenta $e) => ['valor' => $e->value, 'etiqueta' => $e->etiqueta()]),
        ];
    }
}
