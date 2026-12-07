<?php

use App\Enums\EstadoProgramado;
use App\Enums\Origen;
use App\Models\Contacto;
use App\Models\Plantilla;
use App\Models\Programado;
use App\Models\Regla;
use App\Models\Toque;
use App\WhatsApp\EstadoConexion;
use Carbon\CarbonImmutable;

function vencido(Contacto $c, string $saleA): Programado
{
    return Programado::create(['contacto_id' => $c->id, 'texto' => 'hola', 'estado' => EstadoProgramado::Programado,
        'sale_a' => CarbonImmutable::parse($saleA, 'America/Bogota')->utc(), 'ciclo' => 1]);
}

beforeEach(function () {
    // Martes 2026-12-08, 10:00 en Bogotá.
    $this->travelTo(CarbonImmutable::parse('2026-12-08 10:00', 'America/Bogota'));
    $this->espacio = espacio();
    $this->contacto = contacto($this->espacio);
});

it('dos vencidos del mismo espacio salen en dos corridas', function () {
    $a = vencido($this->contacto, '2026-12-08 09:00');
    $b = vencido($this->contacto, '2026-12-08 09:30');

    $this->artisan('envios:programados')->assertOk();
    expect($a->fresh()->estado)->toBe(EstadoProgramado::Enviado)->and($b->fresh()->estado)->toBe(EstadoProgramado::Programado);

    $this->travel(1)->minutes();
    $this->artisan('envios:programados');
    expect($b->fresh()->estado)->toBe(EstadoProgramado::Enviado);
});

it('uno para las 21:00 no sale y sale a las 08:00 del siguiente día hábil', function () {
    $p = vencido($this->contacto, '2026-12-11 21:00');

    $this->travelTo(CarbonImmutable::parse('2026-12-11 21:01', 'America/Bogota'));
    $this->artisan('envios:programados');
    expect($p->fresh()->estado)->toBe(EstadoProgramado::Programado);

    $this->travelTo(CarbonImmutable::parse('2026-12-14 08:00', 'America/Bogota'));
    $this->artisan('envios:programados');
    expect($p->fresh()->estado)->toBe(EstadoProgramado::Enviado);
});

it('desconectado no envía ni suma intentos', function () {
    $p = vencido($this->contacto, '2026-12-08 09:00');
    gateway()->estado = EstadoConexion::Desconectado;

    $this->artisan('envios:programados');

    expect($p->fresh()->estado)->toBe(EstadoProgramado::Programado)->and($p->fresh()->intentos)->toBe(0);
});

it('tres fallas del gateway lo dejan fallido', function () {
    $p = vencido($this->contacto, '2026-12-08 09:00');
    gateway()->fallas = 3;

    foreach (range(1, 3) as $i) {
        $this->artisan('envios:programados');
        $this->travel(1)->minutes();
    }

    expect($p->fresh()->estado)->toBe(EstadoProgramado::Fallido)->and($p->fresh()->intentos)->toBe(3);
});

it('una cuenta que pasó a dijo_no deja el programado cancelado', function () {
    $p = vencido($this->contacto, '2026-12-08 09:00');
    $this->contacto->cuenta->update(['estado' => 'dijo_no']);

    $this->artisan('envios:programados');

    expect($p->fresh()->estado)->toBe(EstadoProgramado::Cancelado)->and(gateway()->enviados)->toBe([]);
});

it('un programado por regla sale con origen regla', function () {
    $plantilla = Plantilla::create(['nombre' => 'x', 'texto' => 'hola']);
    $regla = Regla::create(['evento' => 'x', 'plantilla_id' => $plantilla->id, 'activa' => true]);
    $p = vencido($this->contacto, '2026-12-08 09:00');
    $p->update(['regla_id' => $regla->id, 'plantilla_id' => $plantilla->id]);

    $this->artisan('envios:programados');

    expect(Toque::sole()->origen)->toBe(Origen::Regla);
});
