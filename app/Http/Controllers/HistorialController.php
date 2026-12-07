<?php

namespace App\Http\Controllers;

use App\Acciones\TraerHistorial;
use App\Http\Requests\HistorialRequest;
use App\Models\Contacto;
use App\Models\Espacio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class HistorialController extends Controller
{
    public function store(HistorialRequest $request, Contacto $contacto, TraerHistorial $traer): RedirectResponse
    {
        $archivo = $request->validated('archivo');
        $creados = $archivo instanceof UploadedFile
            ? $traer->desdeExportacion($contacto, $archivo, (string) $request->validated('autor'), Espacio::actual()->zona_horaria ?? 'America/Bogota')
            : $traer->handle($contacto);

        return back()->with('ok', "Historial: {$creados} mensajes nuevos.");
    }
}
