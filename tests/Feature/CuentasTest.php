<?php

use App\Enums\Direccion;
use App\Enums\Origen;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\EventoRecibido;
use App\Models\Toque;
use Inertia\Testing\AssertableInertia as Assert;

it('la ficha lista toques y eventos en orden sin lazy loading', function () {
    $e = espacio();
    $c = contacto($e);
    Toque::create(['contacto_id' => $c->id, 'direccion' => Direccion::Sale, 'origen' => Origen::Manual, 'texto' => 'segundo', 'enviado_en' => now()->subHour()]);
    Toque::create(['contacto_id' => $c->id, 'direccion' => Direccion::Sale, 'origen' => Origen::Manual, 'texto' => 'primero', 'enviado_en' => now()->subDay()]);
    EventoRecibido::create(['contacto_id' => $c->id, 'evento' => 'paso_a_on_hold', 'fuente' => 'manual', 'resultado' => 'sin_regla']);

    entrarA($e)->get("/contactos/{$c->id}")->assertInertia(fn (Assert $p) => $p
        ->component('contactos/show')
        ->where('toques.0.texto', 'primero')
        ->where('toques.1.texto', 'segundo')
        ->where('eventos.0.evento', 'paso_a_on_hold'));
});

it('la lista filtra por texto y por estado', function () {
    $e = espacio();
    contacto($e, ['nombre' => 'Red Andina', 'estado' => 'activa']);
    contacto($e, ['nombre' => 'Cable Sur', 'estado' => 'on_hold']);

    entrarA($e)->get('/contactos?q=andina')->assertInertia(fn (Assert $p) => $p->has('contactos.data', 1));
    entrarA($e)->get('/contactos?estado=on_hold')->assertInertia(fn (Assert $p) => $p->has('contactos.data', 1)->where('contactos.data.0.cuenta.nombre', 'Cable Sur'));
});

it('volver de on hold a activa suma un ciclo', function () {
    $e = espacio();
    $c = contacto($e, ['estado' => 'on_hold', 'ciclo' => 1]);

    entrarA($e)->post("/cuentas/{$c->cuenta_id}/estado", ['estado' => 'activa'])->assertSessionHas('ok');

    expect($c->cuenta->fresh()->ciclo)->toBe(2);
});

it('no se puede abrir la ficha de otro espacio', function () {
    $a = espacio();
    $b = Espacio::factory()->create();
    $ajeno = Contacto::withoutGlobalScopes()->find(contacto($b)->id);

    entrarA($a)->get("/contactos/{$ajeno->id}")->assertNotFound();
});
