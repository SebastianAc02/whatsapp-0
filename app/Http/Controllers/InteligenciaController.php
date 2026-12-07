<?php

namespace App\Http\Controllers;

use App\Dominio\Hallazgos;
use App\Dominio\Metricas;
use App\Models\Plantilla;
use App\Models\Regla;
use Inertia\Inertia;
use Inertia\Response;

class InteligenciaController extends Controller
{
    public function __invoke(): Response
    {
        $nombres = Plantilla::query()->get(['id', 'nombre'])->pluck('nombre', 'id');

        return Inertia::render('inteligencia', [
            'resumen' => Metricas::resumen(),
            'reglas' => Regla::query()->pluck('evento', 'id'),
            'porPlantilla' => collect(Metricas::respuestaPorPlantilla())->map(fn ($f) => [...$f, 'nombre' => $nombres[$f['plantilla_id']] ?? '']),
            'hallazgos' => collect(Hallazgos::calcular())->map(fn ($h) => [...$h, 'frase' => Hallazgos::rasgos()[$h['rasgo']]]),
            'propuestas' => Hallazgos::propuestas(),
            'muestraMinima' => (int) config('envios.muestra_minima'),
        ]);
    }
}
