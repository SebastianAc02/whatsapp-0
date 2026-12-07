<?php

namespace App\Http\Controllers;

use App\Acciones\AgregarContacto;
use App\Consultas\FichaContacto;
use App\Consultas\ListaContactos;
use App\Http\Requests\AgregarContactoRequest;
use App\Models\Contacto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactoController extends Controller
{
    public function index(Request $request, ListaContactos $lista): Response
    {
        $filtros = ['q' => $request->string('q')->toString(), 'estado' => $request->string('estado')->toString()];

        return Inertia::render('contactos/index', ['contactos' => $lista->paginar($filtros), 'filtros' => $filtros]);
    }

    public function store(AgregarContactoRequest $request, AgregarContacto $agregar): RedirectResponse
    {
        /** @var array{telefono: string, nombre?: string|null, empresa?: string|null, ciudad?: string|null} $datos */
        $datos = $request->validated();
        $contacto = $agregar->handle($datos);

        return redirect("/contactos/{$contacto->id}")->with('ok', $contacto->wasRecentlyCreated ? 'Número agregado a tu lista.' : 'Ese número ya estaba en tu lista.');
    }

    /** CSV de ejemplo para la lista de trabajo. */
    public function ejemplo(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "empresa,nombre,telefono,ciudad,departamento\nRed Andina,Laura Gómez,3101234567,Bogotá,Cundinamarca\n";
        }, 'lista-ejemplo.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Contacto $contacto, FichaContacto $ficha): Response
    {
        return Inertia::render('contactos/show', $ficha->datos($contacto));
    }
}
