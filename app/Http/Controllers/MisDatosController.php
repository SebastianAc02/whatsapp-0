<?php

namespace App\Http\Controllers;

use App\Acciones\MisDatos;
use App\Http\Requests\BorrarDatosRequest;
use App\Models\Espacio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MisDatosController extends Controller
{
    public function show(): Response
    {
        $e = Espacio::actual();
        $conteos = collect(MisDatos::TABLAS)->mapWithKeys(fn ($t) => [$t => DB::table($t)->where('espacio_id', $e?->id)->count()]);

        return Inertia::render('mis-datos', ['numero' => $e?->numero, 'token' => $e?->api_token, 'conteos' => $conteos, 'url' => url('/api/eventos')]);
    }

    public function exportar(MisDatos $datos): BinaryFileResponse
    {
        $e = Espacio::actual() ?? abort(404);

        return response()->download($datos->exportar($e), "whatsapp-0-{$e->numero}.zip")->deleteFileAfterSend();
    }

    public function destroy(BorrarDatosRequest $request, MisDatos $datos): RedirectResponse
    {
        $datos->borrar(Espacio::actual() ?? abort(404));
        $request->session()->invalidate();

        return redirect('/conectar');
    }
}
