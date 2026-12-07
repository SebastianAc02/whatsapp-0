<?php

use App\Enums\EstadoProgramado;
use App\Models\Contacto;
use App\Models\Programado;

function programado(Contacto $c, array $extra = []): Programado
{
    return Programado::create(array_merge([
        'contacto_id' => $c->id, 'texto' => 'hola', 'estado' => EstadoProgramado::Programado, 'sale_a' => now()->addHour(), 'ciclo' => 1,
    ], $extra));
}

it('frenar lo deja frenado y frenar un enviado da 422', function () {
    $e = espacio();
    $c = contacto($e);
    $p = programado($c);
    $enviado = programado($c, ['estado' => EstadoProgramado::Enviado]);

    entrarA($e)->post("/programados/{$p->id}/frenar")->assertSessionHas('ok');
    entrarA($e)->post("/programados/{$enviado->id}/frenar")->assertStatus(422);

    expect($p->fresh()->estado)->toBe(EstadoProgramado::Frenado);
});

it('editar un FaltaDato lo deja programado', function () {
    $e = espacio();
    $p = programado(contacto($e), ['estado' => EstadoProgramado::FaltaDato, 'texto' => null]);

    entrarA($e)->put("/programados/{$p->id}", ['texto' => 'Carlos, ¿te llamo?'])->assertSessionHas('ok');

    expect($p->fresh()->estado)->toBe(EstadoProgramado::Programado)->and($p->fresh()->texto)->toBe('Carlos, ¿te llamo?');
});

it('un entrante del contacto cancela sus programados con motivo respondio', function () {
    $e = espacio(['instancia' => 'w0-573101234567']);
    $c = contacto($e, [], ['telefono' => '573151112233']);
    $p = programado($c, ['sale_a' => now()->addMinutes(10)]);

    $this->postJson('/webhook/w0-573101234567', fixture('messages-upsert.json'), ['X-Webhook-Secret' => $e->webhook_secret]);

    expect($p->fresh()->estado)->toBe(EstadoProgramado::Cancelado)->and($p->fresh()->motivo)->toBe('respondio');
});

it('mandar ya envía el programado', function () {
    $e = espacio();
    $p = programado(contacto($e));

    entrarA($e)->post("/programados/{$p->id}/mandar")->assertSessionHas('ok');

    expect($p->fresh()->estado)->toBe(EstadoProgramado::Enviado)->and(gateway()->enviados)->toHaveCount(1);
});

it('la lista muestra pendientes por defecto', function () {
    $e = espacio();
    $c = contacto($e);
    programado($c);
    programado($c, ['estado' => EstadoProgramado::Enviado]);

    entrarA($e)->get('/programados')->assertInertia(fn ($p) => $p->component('programados')->has('programados', 1));
});
