<?php

namespace App\Http\Controllers;

use App\Acciones\GuardarPlantilla;
use App\Consultas\ListaPlantillas;
use App\Http\Requests\PlantillaRequest;
use App\Models\Plantilla;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PlantillaController extends Controller
{
    public function index(ListaPlantillas $lista): Response
    {
        return Inertia::render('plantillas', $lista->datos());
    }

    public function store(PlantillaRequest $request, GuardarPlantilla $guardar): RedirectResponse
    {
        $guardar->crear((string) $request->validated('nombre'), (string) $request->validated('texto'));

        return back()->with('ok', 'Texto creado.');
    }

    public function update(PlantillaRequest $request, Plantilla $plantilla, GuardarPlantilla $guardar): RedirectResponse
    {
        $nueva = $guardar->editar($plantilla, (string) $request->validated('nombre'), (string) $request->validated('texto'));

        return back()->with('ok', "Texto guardado como versión {$nueva->version}.");
    }
}
