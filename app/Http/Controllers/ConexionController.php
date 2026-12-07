<?php

namespace App\Http\Controllers;

use App\Acciones\Conectar;
use App\Acciones\Desconectar;
use App\Http\Requests\ConectarRequest;
use App\Models\Espacio;
use App\WhatsApp\EstadoConexion;
use App\WhatsApp\WhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConexionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('conectar', ['paso' => 'numero']);
    }

    public function store(ConectarRequest $request, Conectar $conectar): RedirectResponse
    {
        $inicio = $conectar->iniciar($request->numero());
        $request->session()->put(['conectando_id' => $inicio['espacio']->id, 'requiere_codigo' => $inicio['requiereCodigo'], 'codigo_enviado' => false]);

        return redirect('/conectar/estado');
    }

    public function estado(Request $request, Conectar $conectar): Response|RedirectResponse
    {
        $espacio = Espacio::find($request->session()->get('conectando_id'));
        if ($espacio === null) {
            return redirect('/conectar');
        }
        if ($request->session()->get('requiere_codigo')) {
            return Inertia::render('conectar', ['paso' => 'codigo', 'numero' => $espacio->numero, 'enviado' => (bool) $request->session()->get('codigo_enviado')]);
        }
        $qr = $conectar->comprobar($espacio);

        return $qr === null ? self::entrar($request, $espacio) : Inertia::render('conectar', ['paso' => 'qr', 'numero' => $espacio->numero, 'qr' => $qr]);
    }

    public static function entrar(Request $request, Espacio $espacio): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->forget(['conectando_id', 'requiere_codigo', 'codigo_enviado']);
        $request->session()->put('espacio_id', $espacio->id);

        return redirect('/');
    }

    /** Pantalla "Conectar" dentro de la app: estado del número y QR si se cayó la sesión. */
    public function panel(WhatsAppGateway $gateway): Response
    {
        $espacio = Espacio::actual() ?? abort(404);
        $estado = $gateway->estadoConexion($espacio);

        return Inertia::render('conexion', [
            'estado' => $estado->value,
            'qr' => $estado === EstadoConexion::Conectado ? null : $gateway->conectar($espacio),
            'numero' => $espacio->numero,
        ]);
    }

    public function desconectar(Request $request, Desconectar $desconectar): RedirectResponse
    {
        $desconectar->handle(Espacio::actual() ?? abort(404), $request->boolean('borrar'));
        $request->session()->invalidate();

        return redirect('/desconectado');
    }

    /** Pantalla final: lo que falta cerrar del lado del celular. */
    public function desconectado(): Response
    {
        return Inertia::render('desconectado', ['dispositivo' => config('services.evolution.dispositivo')]);
    }

    public function salir(Request $request): RedirectResponse
    {
        $request->session()->invalidate();

        return redirect('/conectar');
    }
}
