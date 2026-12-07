<?php

use App\Casts\Telefono;

it('normaliza teléfonos colombianos', function (string $entrada) {
    expect(Telefono::normalizar($entrada))->toBe('573101234567');
})->with(['3101234567', '310 123 4567', '+57 310 123 4567', '+57 310-123-4567', '573101234567', '573101234567@s.whatsapp.net']);

it('acepta fijos colombianos que empiezan por 60', function () {
    expect(Telefono::normalizar('601 234 5678'))->toBe('576012345678');
});

it('lee números de otros países', function (string $entrada) {
    expect(Telefono::normalizar($entrada))->toBe('14155552671');
})->with(['+1 415 555 2671', '14155552671']);

it('da null con algo que no es teléfono', function () {
    expect(Telefono::normalizar('hola'))->toBeNull()
        ->and(Telefono::normalizar('123'))->toBeNull()
        ->and(Telefono::normalizar('12345'))->toBeNull()
        ->and(Telefono::normalizar('1234567890@lid'))->toBeNull();
});

it('explica el error en palabras', function () {
    expect(Telefono::error('12345'))->toContain('no parece válido para Colombia')
        ->and(Telefono::error('+1 23'))->toContain('indicativo');
});
