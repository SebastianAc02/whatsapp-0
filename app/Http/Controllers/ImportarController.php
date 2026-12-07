<?php

namespace App\Http\Controllers;

use App\Acciones\ImportarCsv;
use App\Http\Requests\ImportarRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class ImportarController extends Controller
{
    public function __invoke(ImportarRequest $request, ImportarCsv $importar): RedirectResponse
    {
        /** @var UploadedFile $archivo */
        $archivo = $request->validated('archivo');
        $r = $importar->handle($archivo);
        $detalle = collect(['repetidas' => $r['repetidas'], 'inválidas' => $r['invalidas']])
            ->filter()->map(fn ($filas, $tipo) => "filas {$tipo}: ".implode(', ', $filas))->implode('; ');

        return back()->with('ok', "Se crearon {$r['creadas']} contactos.".($detalle ? " Sin subir, {$detalle}." : ''));
    }
}
