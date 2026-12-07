<?php

namespace App\Consultas;

use App\Enums\EstadoCampana;
use App\Enums\EstadoProgramado;
use App\Enums\TipoLista;
use App\Models\Campana;
use App\Models\CampanaContacto;
use App\Models\Espacio;
use App\Models\Programado;
use Carbon\CarbonImmutable;

/**
 * Cómo va cada lista y su resultado en una frase.
 * Dieron número: la corrección manual del dueño y, si no la hay, el celular detectado en su respuesta.
 */
class ResultadoCampana
{
    /** Diferencia en puntos de "dieron número" para decir cuál texto va ganando. */
    public const DIFERENCIA_GANADORA = 10;

    /**
     * Las que se están enviando (o pausadas) si $enCurso, o las ya terminadas o canceladas.
     *
     * @return list<array<string, mixed>>
     */
    public function listas(bool $enCurso): array
    {
        $campanas = Campana::with(['contactos.contacto.cuenta', 'contactos.programado'])->latest()->latest('id')->get();

        return $campanas->map(fn (Campana $c) => $this->resumen($c))
            ->filter(fn (array $r) => $enCurso === in_array($r['estado'], ['activa', 'pausada'], true))
            ->values()->all();
    }

    /** @return array<string, mixed> */
    public function resumen(Campana $c): array
    {
        $filas = $c->contactos;
        $pendientes = $filas->filter(fn (CampanaContacto $f) => $f->programado?->estado->pendiente() ?? false);
        $enviados = $filas->whereNotNull('enviado_en');
        $proximo = $c->estado === EstadoCampana::Activa
            ? $pendientes->map(fn (CampanaContacto $f) => $f->programado)->filter(fn (?Programado $p) => $p?->estado === EstadoProgramado::Programado)->min('sale_a')
            : null;
        $porBoton = $c->tipo !== TipoLista::Pbx;
        // Las de botón son del día: siguen abiertas hoy aunque no tengan nada pendiente.
        $terminada = $porBoton ? ! self::esDeHoy($c) && $pendientes->isEmpty() : $pendientes->isEmpty();

        $base = [
            'id' => $c->id, 'nombre' => $c->nombre, 'tipo' => $c->tipo->value,
            'estado' => $c->estado === EstadoCampana::Activa && $terminada ? 'terminada' : $c->estado->value,
            'pausa_sola' => $c->motivo_pausa === 'fallas',
            'total' => $filas->count(), 'enviados' => $enviados->count(),
            'proximo' => $proximo instanceof CarbonImmutable ? $proximo->toIso8601String() : null,
        ];
        if ($porBoton) {
            return [...$base, 'resultado' => sprintf('%d de %d con mensaje.', $enviados->count(), $filas->count()), 'numeros' => []];
        }

        $textos = [];
        foreach ($c->conAB() ? ['A', 'B'] : ['A'] as $v) {
            $grupo = $enviados->where('variante', $v);
            $textos[] = ['variante' => $v, 'enviados' => $grupo->count(), 'dieron_numero' => $grupo->filter(fn (CampanaContacto $f) => $f->dioNumero())->count()];
        }

        return [
            ...$base,
            'resultado' => self::frase($textos),
            'numeros' => $filas->filter(fn (CampanaContacto $f) => $f->dioNumero() && $f->numero !== null)
                ->map(fn (CampanaContacto $f) => ['empresa' => $f->contacto->cuenta->nombre, 'numero' => $f->numero, 'contacto_id' => $f->contacto_id])->values(),
        ];
    }

    public static function esDeHoy(Campana $c): bool
    {
        $zona = Espacio::actual()->zona_horaria ?? (string) config('envios.zona_horaria');

        return $c->created_at?->setTimezone($zona)->isSameDay(CarbonImmutable::now($zona)) ?? false;
    }

    /**
     * "Texto 1: 5 de 40 dieron número. Texto 2: 9 de 41 dieron número." más quién va ganando o que aún son pocos.
     *
     * @param  list<array{variante: string, enviados: int, dieron_numero: int}>  $textos
     */
    public static function frase(array $textos): string
    {
        $partes = array_map(fn (array $t) => sprintf('Texto %d: %d de %d dieron número.', $t['variante'] === 'A' ? 1 : 2, $t['dieron_numero'], $t['enviados']), $textos);
        if (count($textos) < 2) {
            return implode(' ', $partes);
        }

        $minimo = (int) config('envios.muestra_minima');
        if (min(array_column($textos, 'enviados')) < $minimo) {
            $partes[] = 'Aún pocos envíos para comparar.';
        } elseif (($gana = self::ganadora($textos)) !== null) {
            $partes[] = "Va ganando el texto {$gana} (es una comparación de porcentajes, no un test estadístico).";
        }

        return implode(' ', $partes);
    }

    /**
     * Número del texto que va ganando (1 o 2), o null si la diferencia es menor a 10 puntos.
     *
     * @param  list<array{variante: string, enviados: int, dieron_numero: int}>  $textos
     */
    public static function ganadora(array $textos): ?int
    {
        [$a, $b] = $textos;
        $pa = 100 * $a['dieron_numero'] / max(1, $a['enviados']);
        $pb = 100 * $b['dieron_numero'] / max(1, $b['enviados']);
        if (abs($pa - $pb) < self::DIFERENCIA_GANADORA) {
            return null;
        }

        return $pa > $pb ? 1 : 2;
    }

    /** "180 mensajes, termina aprox. jueves 11 dic 15:00." */
    public static function resumenCreada(Campana $c): string
    {
        $pendientes = Programado::where('campana_id', $c->id)->where('estado', EstadoProgramado::Programado);
        $total = (clone $pendientes)->count();
        $ultimo = (clone $pendientes)->max('sale_a');

        return $ultimo === null ? "{$total} mensajes." : "{$total} mensajes, termina aprox. ".self::cuando(CarbonImmutable::parse($ultimo, 'UTC')).'.';
    }

    public static function cuando(CarbonImmutable $t): string
    {
        $zona = Espacio::actual()->zona_horaria ?? (string) config('envios.zona_horaria');

        return str_replace('.', '', $t->setTimezone($zona)->locale('es')->translatedFormat('l j M H:i'));
    }
}
