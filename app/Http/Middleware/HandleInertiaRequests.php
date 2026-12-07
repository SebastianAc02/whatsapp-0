<?php

namespace App\Http\Middleware;

use App\Models\Espacio;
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
            'flash' => [
                'ok' => fn () => $request->session()->get('ok'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
