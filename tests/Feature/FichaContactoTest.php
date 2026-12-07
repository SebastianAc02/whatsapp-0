<?php

use Inertia\Testing\AssertableInertia;

it('la ficha es de solo lectura: datos, saludo, historial y listas, sin plantillas para escribir', function () {
    $e = espacio();
    $c = contacto($e, [], ['nombre' => 'Ing. Duber Pérez']);

    entrarA($e)->get("/contactos/{$c->id}")->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->component('contactos/show')
        ->where('contacto.saludo', 'Duber')->has('toques')->has('listas')->missing('plantillas'));
});

it('el saludo se corrige a mano y vacío deja el mensaje sin saludo', function () {
    $e = espacio();
    $c = contacto($e, [], ['nombre' => 'DUBER WIFI MAX']);

    entrarA($e)->post("/contactos/{$c->id}/saludo", ['saludo' => 'Don Duber'])->assertSessionHas('ok');
    expect($c->fresh()->saludo)->toBe('Don Duber');

    entrarA($e)->post("/contactos/{$c->id}/saludo", ['saludo' => ''])->assertSessionHas('ok');
    expect($c->fresh()->saludo)->toBeNull();
});

it('ya no se escribe ni se anota desde la ficha', function () {
    $e = espacio();
    $c = contacto($e);

    entrarA($e)->post("/contactos/{$c->id}/mensajes", ['texto' => 'hola'])->assertNotFound();
    entrarA($e)->post("/contactos/{$c->id}/eventos", ['evento' => 'paso_a_on_hold'])->assertNotFound();
});
