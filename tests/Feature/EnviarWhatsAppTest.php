<?php

use App\Acciones\EnviarWhatsApp;
use App\Enums\EstadoProgramado;
use App\Enums\Origen;
use App\Models\Plantilla;
use App\Models\Programado;
use App\Models\Toque;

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
    $p = Plantilla::create(['nombre' => 'x', 'texto' => '[Nombre], ¿te llamo?']);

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

it('manda y programa desde la ficha', function () {
    $e = espacio();
    $c = contacto($e);

    entrarA($e)->post("/contactos/{$c->id}/mensajes", ['texto' => 'ya'])->assertSessionHas('ok');
    entrarA($e)->post("/contactos/{$c->id}/mensajes", ['texto' => 'luego', 'sale_a' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHas('ok');

    expect(Toque::sole()->texto)->toBe('ya')
        ->and(Programado::sole()->estado)->toBe(EstadoProgramado::Programado);
});
