<?php

namespace App\Dominio;

use App\Enums\EstadoProgramado;
use App\Models\EventoRecibido;
use App\Models\Plantilla;
use App\Models\Programado;
use App\Models\Toque;

class Metricas
{
    /**
     * @return array{porRegla: int, aMano: int, frenadosPorRegla: array<int, int>, eventosSinRegla: array<string, int>}
     */
    public static function resumen(): array
    {
        $porOrigen = Toque::where('direccion', 'sale')->selectRaw('origen, count(*) as total')->groupBy('origen')->pluck('total', 'origen');

        return [
            'porRegla' => (int) ($porOrigen['regla'] ?? 0),
            'aMano' => (int) ($porOrigen['manual'] ?? 0) + (int) ($porOrigen['celular'] ?? 0),
            'frenadosPorRegla' => Programado::where('estado', EstadoProgramado::Frenado)->whereNotNull('regla_id')
                ->selectRaw('regla_id, count(*) as total')->groupBy('regla_id')->pluck('total', 'regla_id')->map(fn ($n) => (int) $n)->all(),
            'eventosSinRegla' => EventoRecibido::where('resultado', 'sin_regla')
                ->selectRaw('evento, count(*) as total')->groupBy('evento')->pluck('total', 'evento')->map(fn ($n) => (int) $n)->all(),
        ];
    }

    /**
     * @return list<array{plantilla_id: int, version: int, envios: int, respuestas: int, editados: int}>
     */
    public static function respuestaPorPlantilla(): array
    {
        $grupos = [];
        foreach (Envios::conRespuesta() as $e) {
            if ($e['plantilla_id'] === null) {
                continue;
            }
            $g = $grupos[$e['plantilla_id']] ?? ['envios' => 0, 'respuestas' => 0, 'editados' => 0];
            $g['envios']++;
            $g['respuestas'] += (int) $e['respondio'];
            $g['editados'] += (int) $e['editado'];
            $grupos[$e['plantilla_id']] = $g;
        }
        $versiones = Plantilla::whereIn('id', array_keys($grupos))->pluck('version', 'id');

        $filas = [];
        foreach ($grupos as $id => $g) {
            $filas[] = ['plantilla_id' => $id, 'version' => (int) ($versiones[$id] ?? 1), ...$g];
        }

        return $filas;
    }
}
