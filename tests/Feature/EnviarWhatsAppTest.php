<?php

use App\Acciones\EnviarWhatsApp;
use App\Enums\Origen;
use App\Models\Plantilla;

it('crea el toque con el id del gateway', function () {
    $e = espacio();
    $c = contacto($e);

    $t = app(EnviarWhatsApp::class)->handle($c, 'hola', Origen::Manual);

    expect($t->id_mensaje)->toBe(gateway()->enviados[0]['id'])
        ->and(gateway()->enviados[0]['telefono'])->toBe($c->telefono)
        ->and($t->editado)->toBeFalse();
});

it('marca editado si el texto difiere de lo redactado', function () {
    $e = espacio();
    $c = contacto($e, [], ['nombre' => 'Carlos']);
    $p = Plantilla::create(['nombre' => 'x', 'texto' => '{nombre}, ¿te llamo?']);

    expect(app(EnviarWhatsApp::class)->handle($c, 'Carlos, ¿te llamo?', Origen::Manual, $p)->editado)->toBeFalse()
        ->and(app(EnviarWhatsApp::class)->handle($c, 'Carlos, ¿te llamo hoy?', Origen::Manual, $p)->editado)->toBeTrue();
});

it('editar una plantilla deja dos filas y solo la nueva activa', function () {
    $e = espacio();
    $p = Plantilla::create(['nombre' => 'Paso 3', 'texto' => 'uno']);

    entrarA($e)->put("/plantillas/{$p->id}", ['nombre' => 'Paso 3', 'texto' => 'dos'])->assertSessionHas('ok');

    expect(Plantilla::count())->toBe(2)
        ->and(Plantilla::where('activa', true)->sole()->only(['texto', 'version']))->toBe(['texto' => 'dos', 'version' => 2]);
});
