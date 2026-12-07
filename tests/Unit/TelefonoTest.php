<?php

use App\Casts\Telefono;

it('normaliza teléfonos colombianos', function (string $entrada) {
    expect(Telefono::normalizar($entrada))->toBe('573101234567');
})->with(['310 123 4567', '+57 310-123-4567', '573101234567', '573101234567@s.whatsapp.net']);

it('da null con algo que no es teléfono', function () {
    expect(Telefono::normalizar('hola'))->toBeNull()
        ->and(Telefono::normalizar('123'))->toBeNull()
        ->and(Telefono::normalizar('1234567890@lid'))->toBeNull();
});
