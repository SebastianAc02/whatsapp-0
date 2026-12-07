<?php

namespace App\Http\Controllers;

use App\Acciones\ProbarConexion;
use App\Consultas\Inicio;
use App\Http\Requests\ProbarConexionRequest;
use App\Models\Espacio;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class InicioController extends Controller
{
    public function show(Inicio $inicio): Response
    {
        return Inertia::render('inicio', $inicio->datos(Espacio::actual() ?? abort(404)));
    }

    public function probar(ProbarConexionRequest $request, ProbarConexion $probar): RedirectResponse
    {
        $r = $probar->handle(Espacio::actual() ?? abort(404), (string) $request->telefono(), (string) $request->validated('texto'));

        return back()->with($r['ok'] ? 'ok' : 'error', $r['mensaje']);
    }
}
