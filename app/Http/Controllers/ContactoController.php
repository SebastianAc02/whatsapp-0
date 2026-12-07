<?php

namespace App\Http\Controllers;

use App\Acciones\AgregarContacto;
use App\Casts\Telefono;
use App\Consultas\FichaContacto;
use App\Consultas\ListaContactos;
use App\Consultas\ResultadoCampana;
use App\Dominio\Saludo;
use App\Http\Requests\AgregarContactoRequest;
use App\Models\Contacto;
use App\Models\Espacio;
use App\WhatsApp\WhatsAppGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ContactoController extends Controller
{
    public function index(Request $request, ListaContactos $lista, ResultadoCampana $listas): Response
    {
        $filtros = ['q' => $request->string('q')->toString(), 'estado' => $request->string('estado')->toString()];

        return Inertia::render('contactos/index', ['contactos' => $lista->paginar($filtros), 'filtros' => $filtros, 'enviadas' => $listas->listas(false)]);
    }

    public function store(AgregarContactoRequest $request, AgregarContacto $agregar): RedirectResponse
    {
        /** @var array{telefono: string, nombre?: string|null, empresa?: string|null, ciudad?: string|null} $datos */
        $datos = $request->validated();
        $contacto = $agregar->handle($datos);

        return redirect("/contactos/{$contacto->id}")->with('ok', $contacto->wasRecentlyCreated ? 'Número agregado a tu lista.' : 'Ese número ya estaba en tu lista.');
    }

    /**
     * Consulta de paso para "Agregar número": si el número tiene WhatsApp y su nombre de perfil.
     * No se guarda nada; si WhatsApp no contesta, el formulario sigue igual.
     */
    public function perfil(Request $request, WhatsAppGateway $gateway): JsonResponse
    {
        $request->validate(['telefono' => ['required', 'string', 'max:30']]);
        $telefono = Telefono::normalizar((string) $request->input('telefono'), (string) config('envios.pais'));
        $espacio = Espacio::actual();
        if ($telefono === null || $espacio === null) {
            return response()->json(['tiene_whatsapp' => null, 'nombre' => null]);
        }

        try {
            $perfil = $gateway->perfil($espacio, $telefono);
        } catch (Throwable) {
            return response()->json(['tiene_whatsapp' => null, 'nombre' => null]);
        }

        return response()->json(['tiene_whatsapp' => $perfil->tieneWhatsApp, 'nombre' => $perfil->nombre]);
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

    /** Corrige a mano el nombre con que se saluda. Vacío: el mensaje sale sin saludo. */
    public function saludo(Request $request, Contacto $contacto): RedirectResponse
    {
        $saludo = trim((string) $request->validate(['saludo' => ['nullable', 'string', 'max:40']], ['saludo.max' => 'El saludo es muy largo: usa solo el nombre.'])['saludo']);
        $contacto->update(['saludo' => $saludo === '' ? null : Saludo::sinEmojis($saludo)]);

        return back()->with('ok', $saludo === '' ? 'Listo: a esta persona le sale sin saludo.' : "Listo: ahora la saluda como {$contacto->saludo}.");
    }
}
