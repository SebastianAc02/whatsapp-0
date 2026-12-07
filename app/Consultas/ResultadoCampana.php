<?php

namespace App\Consultas;

use App\Enums\EstadoCampana;
use App\Enums\EstadoProgramado;
use App\Models\Campana;
use App\Models\CampanaContacto;
use App\Models\Espacio;
use App\Models\Programado;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lista y detalle de campañas, con el resultado por plantilla.
 * Respondieron: el contacto escribió en las 48 horas siguientes al envío.
 * Dieron número: la corrección manual del dueño, y si no la hay, el celular detectado.
 */
class ResultadoCampana
{
    /** Diferencia en puntos de "dieron número" para decir cuál gana. */
    public const DIFERENCIA_GANADORA = 10;

    /** @return list<array<string, mixed>> */
    public function lista(): array
    {
        $campanas = Campana::latest()->latest('id')->get();
        $conteos = Programado::whereIn('campana_id', $campanas->pluck('id'))
            ->selectRaw('campana_id, count(*) as total, sum(case when estado = ? then 1 else 0 end) as enviados, sum(case when estado in (?, ?) then 1 else 0 end) as pendientes',
                [EstadoProgramado::Enviado->value, EstadoProgramado::Programado->value, EstadoProgramado::FaltaDato->value])
            ->groupBy('campana_id')->get()->keyBy('campana_id');

        return $campanas->map(function (Campana $c) use ($conteos) {
            $n = $conteos->get($c->id);

            return [
                'id' => $c->id, 'nombre' => $c->nombre, 'estado' => $this->estado($c, (int) ($n->pendientes ?? 0)),
                'motivo_pausa' => $c->motivo_pausa, 'total' => (int) ($n->total ?? 0), 'enviados' => (int) ($n->enviados ?? 0),
                'creada' => $c->created_at?->toIso8601String(),
            ];
        })->values()->all();
    }

    /** @return array<string, mixed> */
    public function detalle(Campana $c): array
    {
        $filas = CampanaContacto::where('campana_id', $c->id)->with(['contacto.cuenta', 'programado'])->orderBy('orden')->get();
        $respondio = $this->respondieron($filas);
        $pendientes = $filas->filter(fn (CampanaContacto $f) => $f->programado?->estado->pendiente() ?? false)->count();
        $proximo = $c->estado === EstadoCampana::Activa
            ? $filas->map(fn (CampanaContacto $f) => $f->programado)->filter(fn (?Programado $p) => $p?->estado === EstadoProgramado::Programado)->min('sale_a')
            : null;
        $ultimo = $filas->map(fn (CampanaContacto $f) => $f->programado)->filter(fn (?Programado $p) => $p?->estado === EstadoProgramado::Programado)->max('sale_a');

        $variantes = [];
        foreach (['A', 'B'] as $v) {
            $grupo = $filas->where('variante', $v);
            $enviados = $grupo->whereNotNull('enviado_en');
            $variantes[] = [
                'variante' => $v, 'plantilla' => $c->plantilla($v), 'total' => $grupo->count(), 'enviados' => $enviados->count(),
                'respondieron' => $enviados->filter(fn (CampanaContacto $f) => $respondio[$f->id] ?? false)->count(),
                'dieron_numero' => $enviados->filter(fn (CampanaContacto $f) => $f->dioNumero())->count(),
                'pendientes' => $grupo->filter(fn (CampanaContacto $f) => $f->programado?->estado->pendiente() ?? false)->count(),
                'muestra_chica' => $enviados->count() < (int) config('envios.muestra_minima'),
            ];
        }

        return [
            'campana' => [
                'id' => $c->id, 'nombre' => $c->nombre, 'estado' => $this->estado($c, $pendientes), 'motivo_pausa' => $c->motivo_pausa,
                'intervalo_min' => $c->intervalo_min, 'intervalo_max' => $c->intervalo_max, 'total' => $filas->count(),
                'enviados' => $filas->whereNotNull('enviado_en')->count(), 'proximo' => $proximo?->toIso8601String(),
                'termina' => $ultimo === null ? null : self::cuando($ultimo, $c),
                'rechazadas' => $c->rechazadas ?? [],
            ],
            'variantes' => $variantes,
            'ganadora' => self::ganadora($variantes),
            'contactos' => $filas->map(fn (CampanaContacto $f) => [
                'id' => $f->id, 'contacto_id' => $f->contacto_id, 'empresa' => $f->contacto->cuenta->nombre, 'nombre' => $f->contacto->nombre,
                'telefono' => $f->contacto->telefono, 'ciudad' => $f->contacto->cuenta->ciudad, 'variante' => $f->variante,
                'estado' => $f->programado->estado->value ?? 'cancelado', 'motivo' => $f->programado?->motivo,
                'sale_a' => $f->programado?->sale_a->toIso8601String(), 'enviado_en' => $f->enviado_en?->toIso8601String(),
                'respondio' => $respondio[$f->id] ?? false, 'numero' => $f->dioNumero() ? $f->numero : null, 'dio_numero' => $f->dioNumero(),
            ])->values(),
        ];
    }

    /**
     * Frase de la plantilla que va ganando, o null si alguna tiene muestra chica o la diferencia es menor a 10 puntos.
     *
     * @param  list<array{variante: string, enviados: int, dieron_numero: int, muestra_chica: bool}>  $variantes
     */
    public static function ganadora(array $variantes): ?string
    {
        [$a, $b] = $variantes;
        if ($a['muestra_chica'] || $b['muestra_chica']) {
            return null;
        }
        $pa = 100 * $a['dieron_numero'] / $a['enviados'];
        $pb = 100 * $b['dieron_numero'] / $b['enviados'];
        if (abs($pa - $pb) < self::DIFERENCIA_GANADORA) {
            return null;
        }
        [$gana, $pierde, $pg, $pp] = $pa > $pb ? [$a, $b, $pa, $pb] : [$b, $a, $pb, $pa];

        return sprintf('Va ganando la plantilla %s: %d de %d dieron número (%d%%) contra %d de %d (%d%%) de la %s.',
            $gana['variante'], $gana['dieron_numero'], $gana['enviados'], round($pg), $pierde['dieron_numero'], $pierde['enviados'], round($pp), $pierde['variante']);
    }

    /** "180 envíos, termina aprox. jueves 11 dic 15:00" */
    public static function resumen(Campana $c): string
    {
        $pendientes = Programado::where('campana_id', $c->id)->where('estado', EstadoProgramado::Programado);
        $total = (clone $pendientes)->count();
        $ultimo = (clone $pendientes)->max('sale_a');

        return $ultimo === null ? "{$total} envíos." : "{$total} envíos, termina aprox. ".self::cuando(CarbonImmutable::parse($ultimo, 'UTC'), $c).'.';
    }

    private static function cuando(CarbonImmutable $t, Campana $c): string
    {
        $zona = Espacio::find($c->espacio_id)->zona_horaria ?? (string) config('envios.zona_horaria');

        return str_replace('.', '', $t->setTimezone($zona)->locale('es')->translatedFormat('l j M H:i'));
    }

    private function estado(Campana $c, int $pendientes): string
    {
        return $c->estado === EstadoCampana::Activa && $pendientes === 0 ? 'terminada' : $c->estado->value;
    }

    /**
     * @param  Collection<int, CampanaContacto>  $filas
     * @return array<int, bool>
     */
    private function respondieron(Collection $filas): array
    {
        $entrantes = [];
        DB::table('toques')->whereIn('contacto_id', $filas->pluck('contacto_id'))->where('direccion', 'entra')
            ->get(['contacto_id', 'enviado_en'])
            ->each(function ($t) use (&$entrantes) {
                $entrantes[$t->contacto_id][] = CarbonImmutable::parse($t->enviado_en, 'UTC');
            });

        $r = [];
        foreach ($filas as $f) {
            $en = $f->enviado_en;
            $r[$f->id] = $en !== null && collect($entrantes[$f->contacto_id] ?? [])
                ->contains(fn (CarbonImmutable $e) => $e->greaterThan($en) && $e->lessThanOrEqualTo($en->addHours(48)));
        }

        return $r;
    }
}
