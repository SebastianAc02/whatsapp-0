<?php

use App\Acciones\MisDatos;
use App\Enums\Direccion;
use App\Models\Espacio;
use App\Models\Toque;
use App\WhatsApp\EvolutionGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->espacio = espacio(['conectado' => true]);
    $c = contacto($this->espacio);
    Toque::create(['contacto_id' => $c->id, 'direccion' => Direccion::Entra, 'texto' => 'hola', 'enviado_en' => now()]);
});

it('desconectar sin borrar deja los datos, cierra la instancia y la sesión', function () {
    entrarA($this->espacio)->post('/desconectar', ['borrar' => false])->assertRedirect('/desconectado');

    expect(Toque::withoutGlobalScopes()->where('espacio_id', $this->espacio->id)->count())->toBe(1)
        ->and($this->espacio->fresh()->conectado)->toBeFalse()
        ->and(gateway()->cerrados)->toBe([$this->espacio->instancia]);
    $this->get('/contactos')->assertRedirect('/conectar');
});

it('desconectar borrando deja cero filas del espacio y cierra la instancia', function () {
    entrarA($this->espacio)->post('/desconectar', ['borrar' => true])->assertRedirect('/desconectado');

    foreach (MisDatos::TABLAS as $tabla) {
        expect(DB::table($tabla)->where('espacio_id', $this->espacio->id)->count())->toBe(0);
    }
    expect(Espacio::find($this->espacio->id))->toBeNull()->and(gateway()->cerrados)->toBe([$this->espacio->instancia]);
});

it('cerrar la instancia hace logout y delete en Evolution', function () {
    Http::preventStrayRequests();
    Http::fake(['*/instance/logout/*' => Http::response([], 200), '*/instance/delete/*' => Http::response([], 200)]);

    (new EvolutionGateway)->cerrar($this->espacio);

    Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/instance/logout/'.$this->espacio->instancia));
    Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/instance/delete/'.$this->espacio->instancia));
});

it('la pantalla final nombra el dispositivo que configura Evolution', function () {
    $this->get('/desconectado')->assertOk()->assertInertia(fn ($p) => $p->component('desconectado')->where('dispositivo', 'w0 Seguimientos'));
});
