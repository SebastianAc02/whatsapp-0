<?php

use App\Dominio\Saludo;

it('saca el nombre de pila', function (?string $nombre, ?string $saludo) {
    expect(Saludo::de($nombre))->toBe($saludo);
})->with([
    ['Duber WiFi Max', 'Duber'],
    ['duber - wifimax', 'Duber'],
    ['Duber - WiFi Max', 'Duber'],
    ['Ing. Duber Pérez', 'Duber'],
    ['Ing. Duber Alfonso Pérez', 'Duber'],
    ['María José (Sur Net)', 'María'],
    ['DUBER', 'Duber'],
    ['Doña Rosa | Cable Sur', 'Rosa'],
    ['Carlos de Red Andina', 'Carlos'],
    ['Sra. Ñusta, gerente', 'Ñusta'],
    ['😀 Pedro', 'Pedro'],
    ['', null],
    [null, null],
    ['J', null],
    ['Ing.', null],
]);

it('quita emojis', function () {
    expect(Saludo::sinEmojis('Ana 👍🏽 Ruiz ☎️'))->toBe('Ana Ruiz');
});
