<?php

use App\Enums\EstadoProgramado;

it('valida las transiciones de un programado', function () {
    expect(EstadoProgramado::Enviado->puedePasarA(EstadoProgramado::Programado))->toBeFalse()
        ->and(EstadoProgramado::Programado->puedePasarA(EstadoProgramado::Cancelado))->toBeTrue()
        ->and(EstadoProgramado::FaltaDato->puedePasarA(EstadoProgramado::Programado))->toBeTrue()
        ->and(EstadoProgramado::Frenado->puedePasarA(EstadoProgramado::Programado))->toBeFalse();
});
