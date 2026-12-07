<?php

use App\Acciones\RecibirEvento;
use App\Enums\EstadoProgramado;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\EventoRecibido;
use App\Models\Plantilla;
use App\Models\Programado;
use App\Models\Regla;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->espacio = espacio();
    $this->contacto = contacto($this->espacio, ['ciudad' => 'Pasto', 'departamento' => 'Nariño'], ['nombre' => 'Carlos', 'telefono' => '573151112233']);
    $this->plantilla = Plantilla::create(['nombre' => 'Paso 3', 'texto' => '[Nombre], trabajo con ISPs en [departamento]. ¿Te puedo llamar ahora?']);
    $this->regla = Regla::create(['evento' => 'dos_llamadas_sin_respuesta', 'plantilla_id' => $this->plantilla->id, 'demora_minutos' => 60, 'activa' => true]);
    $this->recibir = app(RecibirEvento::class);
});

it('con regla activa programa el mensaje a la hora calculada', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-08 10:00', 'America/Bogota'));

    $e = $this->recibir->handle('dos_llamadas_sin_respuesta', '315 111 2233', 'crm', 'llamada-1');

    $p = Programado::sole();
    expect($e->resultado)->toBe('programado')
        ->and($p->estado)->toBe(EstadoProgramado::Programado)
        ->and($p->texto)->toBe('Carlos, trabajo con ISPs en Nariño. ¿Te puedo llamar ahora?')
        ->and($p->sale_a->setTimezone('America/Bogota')->format('Y-m-d H:i'))->toBe('2026-12-08 11:00');
});

it('sin regla queda sin_regla y no programa', function () {
    expect($this->recibir->handle('tuvo_reunion', '573151112233', 'crm')->resultado)->toBe('sin_regla')
        ->and(Programado::count())->toBe(0)
        ->and(EventoRecibido::count())->toBe(1);
});

it('una regla apagada cuenta como sin regla', function () {
    $this->regla->update(['activa' => false]);
    expect($this->recibir->handle('dos_llamadas_sin_respuesta', '573151112233', 'crm')->resultado)->toBe('sin_regla');
});

it('un teléfono fuera de la lista queda sin_contacto, sin crear contacto ni guardar el número', function () {
    $e = $this->recibir->handle('dos_llamadas_sin_respuesta', '573009999999', 'crm');

    expect($e->resultado)->toBe('sin_contacto')
        ->and(Contacto::count())->toBe(1)
        ->and(Programado::count())->toBe(0)
        ->and(json_encode(DB::table('eventos_recibidos')->get()))->not->toContain('573009999999')
        ->and(json_encode(DB::table('bitacora')->get()))->not->toContain('573009999999');
});

it('el mismo id_externo dos veces da repetido', function () {
    $this->recibir->handle('dos_llamadas_sin_respuesta', '573151112233', 'crm', 'x1');

    expect($this->recibir->handle('dos_llamadas_sin_respuesta', '573151112233', 'crm', 'x1')->resultado)->toBe('repetido')
        ->and(EventoRecibido::count())->toBe(1);
});

it('la misma regla no se programa dos veces en el mismo ciclo', function () {
    $this->recibir->handle('dos_llamadas_sin_respuesta', '573151112233', 'crm');

    expect($this->recibir->handle('dos_llamadas_sin_respuesta', '573151112233', 'crm')->resultado)->toBe('frenado')
        ->and(Programado::count())->toBe(1);
});

it('una cuenta que dijo que no queda frenado', function () {
    $this->contacto->cuenta->update(['estado' => 'dijo_no']);

    expect($this->recibir->handle('dos_llamadas_sin_respuesta', '573151112233', 'crm')->resultado)->toBe('frenado');
});

it('si falta un dato queda FaltaDato', function () {
    $this->contacto->cuenta->update(['departamento' => null]);
    $this->recibir->handle('dos_llamadas_sin_respuesta', '573151112233', 'crm');

    expect(Programado::sole()->estado)->toBe(EstadoProgramado::FaltaDato);
});

it('el botón de la ficha usa fuente manual', function () {
    entrarA($this->espacio)->post("/contactos/{$this->contacto->id}/eventos", ['evento' => 'paso_a_on_hold'])->assertSessionHas('ok');

    expect(EventoRecibido::sole()->fuente)->toBe('manual');
});

it('un espacio nuevo nace con las dos reglas apagadas', function () {
    $nuevo = Espacio::nuevo('573209998877');

    expect(Regla::withoutGlobalScopes()->where('espacio_id', $nuevo->id)->pluck('activa', 'evento')->all())
        ->toBe(['dos_llamadas_sin_respuesta' => false, 'paso_a_on_hold' => false]);
});
