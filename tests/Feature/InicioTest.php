<?php

use App\Models\Bitacora;
use App\Models\Espacio;
use App\Models\Programado;
use App\Models\Toque;
use Inertia\Testing\AssertableInertia;

it('un espacio recién conectado ve la guía con conectar hecho y la prueba por hacer', function () {
    $e = Espacio::nuevo('573001112233');
    $e->update(['conectado' => true]);

    entrarA($e)->get('/')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->component('inicio')
        ->where('guia.conectado', true)
        ->where('guia.prueba', false));
});

it('con la prueba hecha la guía desaparece y se ven las listas de hoy', function () {
    $e = espacio(['conectado' => true]);
    Bitacora::anotar('prueba_conexion', ['espacio_id' => $e->id], ['ok' => true]);
    entrarA($e)->post('/listas', ['tipo' => 'llamar', 'fuente' => 'texto', 'numeros' => '3105551234', 'plantilla_a' => 'Te llamé. ¿Hablamos?']);

    entrarA($e)->get('/')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->component('inicio')
        ->where('guia', null)
        ->has('listas', 1)
        ->where('listas.0.tipo', 'llamar'));
});

it('la prueba de conexión sale por el gateway y no guarda mensaje ni número', function () {
    $e = espacio(['conectado' => true]);

    entrarA($e)->post('/conexion/prueba', ['telefono' => $e->numero, 'texto' => 'Prueba de conexión'])
        ->assertSessionHas('ok', fn ($m) => str_starts_with($m, 'Salió a las'));

    $b = Bitacora::where('tipo', 'prueba_conexion')->firstOrFail();
    expect(gateway()->enviados)->toHaveCount(1)
        ->and(Toque::count())->toBe(0)->and(Programado::count())->toBe(0)
        ->and(json_encode($b->detalle))->not->toContain($e->numero)->not->toContain('Prueba');
});

it('si la prueba falla lo dice en palabras simples y no marca el paso', function () {
    $e = espacio(['conectado' => true]);
    gateway()->fallas = 1;

    entrarA($e)->post('/conexion/prueba', ['telefono' => $e->numero, 'texto' => 'Prueba'])->assertSessionHas('error');

    entrarA($e)->get('/')->assertInertia(fn (AssertableInertia $p) => $p->where('guia.prueba', false));
});

it('la pantalla de conexión ofrece la prueba cuando está conectado', function () {
    $e = espacio(['conectado' => true]);

    entrarA($e)->get('/conexion')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->component('conexion')->where('estado', 'conectado')->where('numero', $e->numero));
});
