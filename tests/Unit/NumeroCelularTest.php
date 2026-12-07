<?php

use App\Dominio\NumeroCelular;

it('detecta un celular colombiano en la respuesta', function (string $texto, ?string $esperado) {
    expect(NumeroCelular::detectar($texto))->toBe($esperado);
})->with([
    ['3101234567', '3101234567'],
    ['+57 310 123 4567', '3101234567'],
    ['310-123-4567', '3101234567'],
    ['el gerente es Juan, 310.123.4567', '3101234567'],
    ['57 3101234567', '3101234567'],
    ['no está', null],
    ['6014567890', null],
    ['31012345678', null],
]);
