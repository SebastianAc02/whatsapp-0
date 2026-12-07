<?php

use App\Dominio\HorarioEnvio;
use Carbon\CarbonImmutable;

it('del viernes 17:45 pasa al lunes 08:00 si ya no cabe y del martes 10:00 queda igual', function () {
    $z = 'America/Bogota';
    // 2026-12-04 es viernes.
    $tarde = HorarioEnvio::siguienteApertura(CarbonImmutable::parse('2026-12-04 18:05', $z), $z);
    expect($tarde->setTimezone($z)->format('D Y-m-d H:i'))->toBe('Mon 2026-12-07 08:00');

    $dentro = HorarioEnvio::siguienteApertura(CarbonImmutable::parse('2026-12-04 17:45', $z), $z);
    expect($dentro->setTimezone($z)->format('D H:i'))->toBe('Fri 17:45');

    $martes = HorarioEnvio::siguienteApertura(CarbonImmutable::parse('2026-12-08 10:00', $z), $z);
    expect($martes->setTimezone($z)->format('D H:i'))->toBe('Tue 10:00');
});

it('de madrugada abre el mismo día a las 08:00 y el sábado pasa al lunes', function () {
    $z = 'America/Bogota';
    expect(HorarioEnvio::siguienteApertura(CarbonImmutable::parse('2026-12-08 05:00', $z), $z)->setTimezone($z)->format('D H:i'))->toBe('Tue 08:00')
        ->and(HorarioEnvio::siguienteApertura(CarbonImmutable::parse('2026-12-05 09:00', $z), $z)->setTimezone($z)->format('D H:i'))->toBe('Mon 08:00');
});
