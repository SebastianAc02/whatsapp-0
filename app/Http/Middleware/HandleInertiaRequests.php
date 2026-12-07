<?php

namespace App\Http\Middleware;

use App\Enums\Direccion;
use App\Models\Espacio;
use App\Models\Toque;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'espacio' => function () {
                $espacio = Espacio::actual();

                return $espacio === null ? null : ['numero' => $espacio->numero, 'conectado' => $espacio->conectado];
            },
            'gateway' => config('envios.gateway'),
            // Inteligencia aparece en el menú cuando ya hay muestra para decir algo.
            'inteligencia' => fn () => Espacio::actual() !== null
                && Toque::where('direccion', Direccion::Sale)->count() >= (int) config('envios.muestra_minima'),
            'flash' => [
                'ok' => fn () => $request->session()->get('ok'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
