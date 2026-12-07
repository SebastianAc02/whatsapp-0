<?php

namespace App\Http\Controllers;

use App\Acciones\EditarProgramado;
use App\Acciones\EnviarProgramado;
use App\Consultas\ListaProgramados;
use App\Http\Requests\EditarProgramadoRequest;
use App\Models\Espacio;
use App\Models\Programado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProgramadoController extends Controller
{
    public function index(Request $request, ListaProgramados $lista): Response
    {
        return Inertia::render('programados', $lista->datos($request->string('estado')->toString()));
    }

    public function frenar(Programado $programado, EditarProgramado $editar): RedirectResponse
    {
        abort_unless($editar->frenar($programado), 422, 'Este mensaje ya no se puede frenar.');

        return back()->with('ok', 'Mensaje frenado.');
    }

    public function update(EditarProgramadoRequest $request, Programado $programado, EditarProgramado $editar): RedirectResponse
    {
        $zona = Espacio::actual()->zona_horaria ?? 'America/Bogota';
        abort_unless($editar->handle($programado, (string) $request->validated('texto'), $request->saleA($zona)), 422, 'Este mensaje ya no se puede editar.');

        return back()->with('ok', 'Mensaje editado.');
    }

    public function mandar(Programado $programado, EnviarProgramado $enviar): RedirectResponse
    {
        $estado = $enviar->handle($programado);

        return back()->with($estado->value === 'enviado' ? 'ok' : 'error', "El mensaje quedó: {$estado->etiqueta()}.");
    }
}
