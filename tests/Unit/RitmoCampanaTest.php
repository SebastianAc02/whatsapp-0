<?php

use App\Dominio\HorarioEnvio;
use App\Dominio\RepartoAB;
use App\Dominio\RitmoCampana;
use Carbon\CarbonImmutable;

it('reparte A y B por mitades, con diferencia de uno como máximo', function (int $n) {
    $reparto = RepartoAB::repartir(range(1, $n));
    $a = count(array_filter($reparto, fn ($r) => $r[1] === 'A'));
    $b = count(array_filter($reparto, fn ($r) => $r[1] === 'B'));

    expect($a + $b)->toBe($n)
        ->and(abs($a - $b))->toBeLessThanOrEqual(1)
        ->and(collect($reparto)->pluck(0)->sort()->values()->all())->toBe(range(1, $n));
})->with([2, 7, 180, 181]);

it('baraja la lista antes de repartir', function () {
    $ordenes = collect(range(1, 20))->map(fn () => implode(',', array_column(RepartoAB::repartir(range(1, 30)), 0)))->unique();

    expect($ordenes->count())->toBeGreaterThan(1);
});

it('cada intervalo cae al azar dentro del rango, en segundos', function () {
    // Martes 8:00 en Bogotá: 20 envíos de 10 a 20 minutos caben en el día.
    $desde = CarbonImmutable::parse('2026-12-08 08:00', 'America/Bogota');
    $horas = RitmoCampana::planificar($desde, 20, 10, 20, 'America/Bogota');

    expect($horas[0]->equalTo($desde))->toBeTrue();
    $saltos = [];
    foreach (array_slice($horas, 1) as $i => $h) {
        $saltos[] = (int) $horas[$i]->diffInSeconds($h);
    }
    expect(min($saltos))->toBeGreaterThanOrEqual(600)
        ->and(max($saltos))->toBeLessThanOrEqual(1200)
        ->and(count(array_unique($saltos)))->toBeGreaterThan(10);
});

it('respeta el horario: lo que cae fuera pasa a la siguiente apertura con su intervalo', function () {
    // Viernes 17:30 en Bogotá: 10 envíos no caben, el resto sale el lunes después de las 8:00.
    $desde = CarbonImmutable::parse('2026-12-11 17:30', 'America/Bogota');
    $horas = RitmoCampana::planificar($desde, 10, 10, 20, 'America/Bogota');

    foreach ($horas as $h) {
        expect(HorarioEnvio::dentro($h, 'America/Bogota'))->toBeTrue();
    }
    $lunes = collect($horas)->filter(fn ($h) => $h->setTimezone('America/Bogota')->isMonday());
    expect($lunes)->not->toBeEmpty();
    $primeroLunes = $lunes->first()->setTimezone('America/Bogota');
    expect($primeroLunes->format('H:i') >= '08:10')->toBeTrue()->and($primeroLunes->format('H:i') <= '08:20')->toBeTrue();
});

it('fuera del horario el primero tampoco sale de inmediato', function () {
    $horas = RitmoCampana::planificar(CarbonImmutable::parse('2026-12-12 10:00', 'America/Bogota'), 1, 10, 20, 'America/Bogota');

    expect($horas[0]->setTimezone('America/Bogota')->format('Y-m-d'))->toBe('2026-12-14');
});
