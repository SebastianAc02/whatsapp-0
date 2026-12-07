<?php

namespace App\Http\Controllers;

use App\Acciones\ControlCampana;
use App\Acciones\CrearCampana;
use App\Consultas\ResultadoCampana;
use App\Http\Requests\CampanaRequest;
use App\Http\Requests\NumeroCampanaRequest;
use App\Models\Campana;
use App\Models\CampanaContacto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampanaController extends Controller
{
    public function index(ResultadoCampana $r): Response
    {
        return Inertia::render('campanas/index', ['campanas' => $r->lista()]);
    }

    public function show(Campana $campana, ResultadoCampana $r): Response
    {
        return Inertia::render('campanas/show', $r->detalle($campana));
    }

    public function store(CampanaRequest $request, CrearCampana $crear): RedirectResponse
    {
        /** @var UploadedFile $archivo */
        $archivo = $request->validated('archivo');
        $campana = $crear->handle($request->safe()->except('archivo'), $archivo);
        $rechazadas = count($campana->rechazadas ?? []);

        return redirect("/campanas/{$campana->id}")->with('ok', ResultadoCampana::resumen($campana).($rechazadas > 0 ? " {$rechazadas} filas no entraron: el motivo está abajo." : ''));
    }

    public function ejemplo(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "empresa,telefono,ciudad,departamento,nombre\nRed Andina,+57 601 456 7890,Bogotá,Cundinamarca,\nCable Norte,3101234567,Cúcuta,Norte de Santander,\n";
        }, 'campana-ejemplo.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pausar(Campana $campana, ControlCampana $control): RedirectResponse
    {
        abort_unless($control->pausar($campana), 422, 'Esta campaña no se puede pausar.');

        return back()->with('ok', 'Campaña pausada. No sale nada hasta que la reanudes.');
    }

    public function reanudar(Campana $campana, ControlCampana $control): RedirectResponse
    {
        abort_unless($control->reanudar($campana), 422, 'Esta campaña no se puede reanudar.');

        return back()->with('ok', 'Campaña reanudada. '.ResultadoCampana::resumen($campana));
    }

    public function cancelar(Campana $campana, ControlCampana $control): RedirectResponse
    {
        abort_unless($control->cancelar($campana), 422, 'Esta campaña ya estaba cancelada.');

        return back()->with('ok', 'Campaña cancelada. Los envíos pendientes no van a salir.');
    }

    public function numero(NumeroCampanaRequest $request, CampanaContacto $campanaContacto, ControlCampana $control): RedirectResponse
    {
        $control->marcarNumero($campanaContacto, $request->boolean('dio'), $request->validated('numero'));

        return back()->with('ok', $request->boolean('dio') ? 'Marcado: dio número.' : 'Marcado: no dio número.');
    }
}
