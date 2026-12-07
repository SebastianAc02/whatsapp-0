<?php

use App\Dominio\PlantillaRedactor;
use App\Models\Plantilla;

it('reemplaza nombre y ciudad', function () {
    $e = espacio();
    $c = contacto($e, ['ciudad' => 'Pasto', 'nombre' => 'Red Andina'], ['nombre' => 'Carlos']);
    $p = Plantilla::create(['nombre' => 'x', 'texto' => '[Nombre], en [ciudad] trabajo con [empresa].']);

    expect(PlantillaRedactor::redactar($p, $c))->toBe('Carlos, en Pasto trabajo con Red Andina.');
});

it('sin ciudad da null y dice qué falta', function () {
    $e = espacio();
    $c = contacto($e, ['ciudad' => null]);
    $p = Plantilla::create(['nombre' => 'x', 'texto' => '[Nombre], en [ciudad]']);

    expect(PlantillaRedactor::redactar($p, $c))->toBeNull()
        ->and(PlantillaRedactor::faltantes($p, $c))->toBe(['ciudad']);
});
