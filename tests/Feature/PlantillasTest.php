<?php

use App\Models\Plantilla;

it('no guarda una plantilla con una variable que no existe y dice cuáles sí', function () {
    $e = espacio();

    entrarA($e)->post('/plantillas', ['nombre' => 'x', 'texto' => 'Hola {gerente}, ¿hablamos?'])
        ->assertSessionHasErrors(['texto' => '{gerente} no existe. Puedes usar {nombre}, {empresa}, {ciudad} y {departamento}.']);

    expect(Plantilla::count())->toBe(0);
});
