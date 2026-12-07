<?php

use App\Dominio\PlantillaRedactor;
use App\Models\Plantilla;

it('reemplaza nombre y ciudad', function () {
    $e = espacio();
    $c = contacto($e, ['ciudad' => 'Pasto', 'nombre' => 'Red Andina'], ['nombre' => 'Carlos']);
    $p = Plantilla::create(['nombre' => 'x', 'texto' => '{nombre}, en {ciudad} trabajo con {empresa}.']);

    expect(PlantillaRedactor::redactar($p, $c))->toBe('Carlos, en Pasto trabajo con Red Andina.');
});

it('sin ciudad da null y dice qué falta', function () {
    $e = espacio();
    $c = contacto($e, ['ciudad' => null]);
    $p = Plantilla::create(['nombre' => 'x', 'texto' => '{nombre}, en {ciudad}']);

    expect(PlantillaRedactor::redactar($p, $c))->toBeNull()
        ->and(PlantillaRedactor::faltantes($p, $c))->toBe(['ciudad']);
});

it('usa el saludo y no el nombre completo', function () {
    $c = contacto(espacio(), [], ['nombre' => 'Ing. Duber Pérez - WiFi Max']);

    expect($c->saludo)->toBe('Duber')
        ->and(PlantillaRedactor::redactar('{nombre}, ¿te llamo?', $c))->toBe('Duber, ¿te llamo?');
});

it('sin saludo quita el comienzo con el nombre y arranca en mayúscula', function (string $plantilla, string $esperado) {
    $c = contacto(espacio(), ['nombre' => 'Red Andina'], ['nombre' => null]);

    expect(PlantillaRedactor::redactar($plantilla, $c))->toBe($esperado);
})->with([
    ['{nombre}, vi que de pronto no es prioridad.', 'Vi que de pronto no es prioridad.'],
    ['Hola {nombre}, ¿cómo va {empresa}?', '¿cómo va Red Andina?'],
    ['Hola {nombre}, te escribo de nuevo.', 'Te escribo de nuevo.'],
]);

it('sin saludo y con el nombre en medio, dice que falta', function () {
    $c = contacto(espacio(), [], ['nombre' => null]);

    expect(PlantillaRedactor::redactar('Te escribo, {nombre}.', $c))->toBeNull()
        ->and(PlantillaRedactor::faltantes('Te escribo, {nombre}.', $c))->toBe(['nombre']);
});

it('detecta variables que no existen', function () {
    expect(PlantillaRedactor::desconocidas('{nombre}, tu {telefono} y {Empresa}'))->toBe(['telefono'])
        ->and(PlantillaRedactor::errorDesconocidas('Hola {gerente}'))->toBe('{gerente} no existe. Puedes usar {nombre}, {empresa}, {ciudad} y {departamento}.')
        ->and(PlantillaRedactor::errorDesconocidas('Hola {nombre}'))->toBeNull();
});
