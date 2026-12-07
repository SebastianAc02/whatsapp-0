<?php

use App\Models\Cuenta;
use App\Models\Espacio;
use Illuminate\Support\Facades\Context;

it('cada espacio solo ve lo suyo', function () {
    $a = Espacio::factory()->create();
    $b = Espacio::factory()->create();
    Cuenta::factory()->create(['espacio_id' => $a->id]);
    $deB = Cuenta::factory()->create(['espacio_id' => $b->id]);

    Context::add('espacio_id', $a->id);

    expect(Cuenta::count())->toBe(1)
        ->and(Cuenta::find($deB->id))->toBeNull();
});

it('asigna el espacio actual al crear', function () {
    $a = espacio();
    $cuenta = Cuenta::create(['nombre' => 'Red Andina']);

    expect($cuenta->espacio_id)->toBe($a->id);
});
