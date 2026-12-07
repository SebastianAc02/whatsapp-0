<?php

namespace App\Http\Controllers;

use App\Acciones\ControlCampana;
use App\Acciones\CrearCampana;
use App\Acciones\RecibirEvento;
use App\Consultas\FilasDeLista;
use App\Consultas\ListaPlantillas;
use App\Consultas\ResultadoCampana;
use App\Dominio\FilasLista;
use App\Dominio\PlantillasBase;
use App\Dominio\RitmoCampana;
use App\Enums\Direccion;
use App\Enums\TipoLista;
use App\Http\Requests\CampanaRequest;
use App\Http\Requests\ListaRequest;
use App\Http\Requests\NumeroCampanaRequest;
use App\Models\Campana;
use App\Models\CampanaContacto;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\Plantilla;
use App\Models\Toque;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** El asistente de listas (¿quiénes?, ¿qué les mandas?, ¿cuándo sale?) y la lista del día como pantalla de trabajo. */
class CampanaController extends Controller
{
    public function nueva(Request $request): Response
    {
        $tipo = TipoLista::tryFrom($request->string('tipo')->toString()) ?? TipoLista::Llamar;

        return Inertia::render('lista-nueva', $this->asistente($tipo, null));
    }

    /** Paso 1: lee las personas sin guardar nada. En PBX calcula además cuándo terminaría con cada ritmo. */
    public function revisar(ListaRequest $request): Response
    {
        $tipo = $request->tipo();
        $r = CrearCampana::revisar($request->filas(), $tipo);
        $zona = Espacio::actual()->zona_horaria ?? (string) config('envios.zona_horaria');
        $termina = $tipo !== TipoLista::Pbx ? [] : collect(CrearCampana::RITMOS)->map(function (array $m) use ($r, $zona) {
            $horas = RitmoCampana::planificar(CarbonImmutable::now(), count($r['listos']), $m[0], $m[1], $zona);

            return $horas === [] ? null : ResultadoCampana::cuando(end($horas));
        })->all();

        return Inertia::render('lista-nueva', $this->asistente($tipo, [...$r, 'termina' => $termina]));
    }

    public function store(CampanaRequest $request, CrearCampana $crear): RedirectResponse
    {
        $datos = [
            'nombre' => $request->nombre(), 'tipo' => $request->tipo(),
            'plantilla_a' => (string) $request->validated('plantilla_a'), 'plantilla_b' => $request->validated('plantilla_b'),
            'ritmo' => $request->validated('ritmo'),
        ];
        $campana = $crear->handle($datos, $request->filas(), $request->saludos());
        $mensaje = $campana->tipo === TipoLista::Pbx
            ? 'Listo, empezó. '.ResultadoCampana::resumenCreada($campana)
            : null;

        return redirect("/listas/{$campana->id}")->with('ok', $mensaje);
    }

    public function show(Campana $campana, FilasDeLista $filas): Response
    {
        return Inertia::render('lista', $filas->datos($campana));
    }

    /** El botón de la fila ("No contestó" o "Lo pasé a on hold"): entra por la misma puerta de eventos, con fuente "boton". */
    public function marcar(CampanaContacto $campanaContacto, RecibirEvento $recibir): RedirectResponse
    {
        $campanaContacto->load(['campana', 'contacto']);
        $evento = $campanaContacto->campana->tipo->evento() ?? abort(422, 'Esta lista no tiene botón.');
        if ($campanaContacto->programado_id !== null || $campanaContacto->enviado_en !== null) {
            return back()->with('error', 'A esta persona ya le salió su mensaje.');
        }
        $respondio = Toque::where('contacto_id', $campanaContacto->contacto_id)->where('direccion', Direccion::Entra)
            ->where('enviado_en', '>=', $campanaContacto->created_at)->exists();
        if ($respondio) {
            return back()->with('error', 'Ya respondió: no sale nada más.');
        }
        $resultado = $recibir->handle($evento, $campanaContacto->contacto->telefono, 'boton')->resultado;

        $saleA = $campanaContacto->fresh()?->programado?->sale_a;
        $fueraDeHorario = $saleA !== null && $saleA->greaterThan(now()->addMinutes(2));

        return back()->with($resultado === 'programado' ? 'ok' : 'error', match ($resultado) {
            'programado' => $fueraDeHorario ? 'Fuera del horario de envío: sale '.ResultadoCampana::cuando($saleA).'.' : 'Sale en el siguiente minuto.',
            'frenado' => 'No sale: esta cuenta está marcada como que dijo que no o fuera de perfil.',
            default => 'No se pudo programar el mensaje.',
        });
    }

    public function deshacer(CampanaContacto $campanaContacto, ControlCampana $control): RedirectResponse
    {
        return $control->deshacer($campanaContacto)
            ? back()->with('ok', 'Deshecho. No sale nada.')
            : back()->with('error', 'Ya salió: no se puede deshacer.');
    }

    public function ejemplo(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "empresa,nombre,telefono,ciudad,departamento\nRed Andina,Duber Pérez,3101234567,Pasto,Nariño\nCable Norte,,+57 601 456 7890,Cúcuta,Norte de Santander\n";
        }, 'lista-ejemplo.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pausar(Campana $campana, ControlCampana $control): RedirectResponse
    {
        abort_unless($control->pausar($campana), 422, 'Esta lista no se puede pausar.');

        return back()->with('ok', 'En pausa. No sale nada hasta que la reanudes.');
    }

    public function reanudar(Campana $campana, ControlCampana $control): RedirectResponse
    {
        abort_unless($control->reanudar($campana), 422, 'Esta lista no se puede reanudar.');

        return back()->with('ok', 'Reanudada. '.ResultadoCampana::resumenCreada($campana));
    }

    public function cancelar(Campana $campana, ControlCampana $control): RedirectResponse
    {
        abort_unless($control->cancelar($campana), 422, 'Esta lista ya estaba cancelada.');

        return back()->with('ok', 'Cancelada. Los mensajes que faltaban no van a salir.');
    }

    public function numero(NumeroCampanaRequest $request, CampanaContacto $campanaContacto, ControlCampana $control): RedirectResponse
    {
        $control->marcarNumero($campanaContacto, $request->boolean('dio'), $request->validated('numero'));

        return back()->with('ok', $request->boolean('dio') ? 'Marcado: dio número.' : 'Marcado: no dio número.');
    }

    /**
     * Lo que necesita el asistente: plantillas para elegir, contactos para marcar y un ejemplo para la vista previa.
     *
     * @param  array<string, mixed>|null  $revision
     * @return array<string, mixed>
     */
    private function asistente(TipoLista $tipo, ?array $revision): array
    {
        $base = PlantillasBase::de($tipo->plantillaBase());

        return [
            'tipo' => $tipo->value,
            'titulo' => $tipo->titulo(),
            'nombre' => ListaRequest::nombrePorDefecto($tipo),
            'revision' => $revision,
            'plantillas' => Plantilla::where('activa', true)->orderBy('id')->get(['id', 'nombre', 'texto']),
            'sugerida' => $base?->id,
            'sugerida_b' => $tipo === TipoLista::Pbx ? PlantillasBase::de('pbx_2')?->id : null,
            'ejemplo' => ListaPlantillas::datosDe(PlantillasBase::contactoDeEjemplo()),
            'contactos' => Inertia::optional(fn () => Contacto::with('cuenta')->orderBy('nombre')->limit(2000)->get()->map(fn (Contacto $c) => [
                'id' => $c->id, 'nombre' => $c->nombre, 'empresa' => FilasLista::empresa($c), 'telefono' => $c->telefono,
            ])),
        ];
    }
}
