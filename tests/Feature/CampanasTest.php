<?php

use App\Acciones\RecibirMensaje;
use App\Consultas\ResultadoCampana;
use App\Enums\EstadoCampana;
use App\Enums\EstadoProgramado;
use App\Enums\Origen;
use App\Models\Bitacora;
use App\Models\Campana;
use App\Models\CampanaContacto;
use App\Models\Contacto;
use App\Models\Programado;
use App\Models\Toque;
use App\WhatsApp\MensajeEntrante;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;

function csvCampana(array $filas): UploadedFile
{
    return UploadedFile::fake()->createWithContent('lista.csv', "empresa,telefono,ciudad,departamento\n".implode("\n", $filas));
}

function filasCampana(int $n): array
{
    return array_map(fn ($i) => "ISP {$i},310".str_pad((string) $i, 7, '0', STR_PAD_LEFT).',Cúcuta,Norte de Santander', range(1, $n));
}

function crearCampana(array $filas, array $datos = []): Campana
{
    entrarA(test()->espacio)->post('/campanas', array_merge([
        'nombre' => 'PBX diciembre', 'plantilla_a' => 'Hola, ¿me regalas el número del gerente de {empresa}?',
        'plantilla_b' => 'Buenas, busco al gerente de {empresa} en {ciudad}.', 'intervalo_min' => 10, 'intervalo_max' => 20,
        'archivo' => csvCampana($filas),
    ], $datos))->assertRedirect();

    return Campana::latest('id')->firstOrFail();
}

function entrante(Contacto $c, string $texto): void
{
    app(RecibirMensaje::class)->handle(test()->espacio, new MensajeEntrante(test()->espacio->instancia, $c->telefono, false, $texto, 'IN'.uniqid(), CarbonImmutable::now()));
}

beforeEach(function () {
    // Martes 2026-12-08, 10:00 en Bogotá.
    $this->travelTo(CarbonImmutable::parse('2026-12-08 10:00', 'America/Bogota'));
    $this->espacio = espacio();
});

it('crea la campaña, mete los contactos a la lista y reparte A/B balanceado', function () {
    $c = crearCampana(filasCampana(9));

    $porVariante = CampanaContacto::where('campana_id', $c->id)->get()->countBy('variante');
    expect(Contacto::count())->toBe(9)
        ->and(Programado::where('campana_id', $c->id)->count())->toBe(9)
        ->and(abs($porVariante['A'] - $porVariante['B']))->toBe(1);
});

it('rechaza filas con su motivo: teléfono inválido, repetido y en otra campaña activa', function () {
    crearCampana(['Vieja,3109999999,Cali,Valle']);
    $c = crearCampana(['Uno,3101111111,Cali,Valle', 'Dos,hola,Cali,Valle', 'Tres,310 111 1111,Cali,Valle', 'Cuatro,3109999999,Cali,Valle', ',3102222222,Cali,Valle'], ['nombre' => 'Nueva']);

    $motivos = collect($c->rechazadas)->pluck('motivo', 'fila');
    expect($c->contactos()->count())->toBe(1)
        ->and($motivos[2])->toBe('Teléfono inválido')
        ->and($motivos[3])->toContain('repetido')
        ->and($motivos[4])->toContain('PBX diciembre')
        ->and($motivos[5])->toBe('Falta la empresa');
});

it('si a la fila le falta el dato que pide la plantilla, queda en FaltaDato', function () {
    $c = crearCampana(['Sin ciudad,3101111111,,'], ['plantilla_a' => 'Hola {ciudad}', 'plantilla_b' => 'Hola {ciudad}']);

    $p = Programado::where('campana_id', $c->id)->firstOrFail();
    expect($p->estado)->toBe(EstadoProgramado::FaltaDato)->and($p->texto)->toBeNull();
});

it('envía con origen campaña y deja el siguiente a un intervalo al azar', function () {
    $c = crearCampana(filasCampana(3));

    $this->artisan('envios:programados');

    $enviado = Programado::where('campana_id', $c->id)->where('estado', EstadoProgramado::Enviado)->firstOrFail();
    $siguiente = Programado::where('campana_id', $c->id)->where('estado', EstadoProgramado::Programado)->orderBy('sale_a')->firstOrFail();
    $segundos = CarbonImmutable::now()->diffInSeconds($siguiente->sale_a);
    expect(Toque::firstOrFail()->origen)->toBe(Origen::Campana)
        ->and($segundos)->toBeGreaterThanOrEqual(600)->toBeLessThanOrEqual(1200)
        ->and(CampanaContacto::where('programado_id', $enviado->id)->first()->enviado_en)->not->toBeNull();
});

it('no envía fuera del horario', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-08 19:00', 'America/Bogota'));
    $c = crearCampana(filasCampana(2));

    $this->artisan('envios:programados');

    expect(Programado::where('campana_id', $c->id)->where('estado', EstadoProgramado::Enviado)->count())->toBe(0)
        ->and(Programado::where('campana_id', $c->id)->min('sale_a'))->toBeGreaterThan(CarbonImmutable::parse('2026-12-09 08:00', 'America/Bogota')->utc());
});

it('si el contacto escribe antes de su turno, su envío se cancela', function () {
    $c = crearCampana(filasCampana(2));
    $cc = CampanaContacto::where('campana_id', $c->id)->orderByDesc('orden')->firstOrFail();

    entrante($cc->contacto, 'Hola, ¿quién es?');

    expect($cc->programado->fresh()->estado)->toBe(EstadoProgramado::Cancelado);
});

it('pausar frena los envíos y reanudar los retoma', function () {
    $c = crearCampana(filasCampana(2));
    entrarA($this->espacio)->post("/campanas/{$c->id}/pausar")->assertRedirect();

    $this->artisan('envios:programados');
    expect(Toque::count())->toBe(0);

    entrarA($this->espacio)->post("/campanas/{$c->id}/reanudar")->assertRedirect();
    $this->artisan('envios:programados');
    expect(Toque::count())->toBe(1);
});

it('cancelar deja los pendientes cancelados', function () {
    $c = crearCampana(filasCampana(3));
    entrarA($this->espacio)->post("/campanas/{$c->id}/cancelar")->assertRedirect();

    expect(Programado::where('campana_id', $c->id)->where('estado', EstadoProgramado::Cancelado)->count())->toBe(3)
        ->and($c->fresh()->estado)->toBe(EstadoCampana::Cancelada);
});

it('se pausa sola después de 5 envíos fallidos seguidos', function () {
    $c = crearCampana(filasCampana(7));
    gateway()->fallas = 100;

    // 5 envíos con 3 intentos cada uno, un intento por minuto.
    foreach (range(1, 15) as $i) {
        $this->artisan('envios:programados');
        $this->travel(1)->minutes();
        Programado::where('campana_id', $c->id)->where('estado', EstadoProgramado::Programado)->update(['sale_a' => now()->subMinute()]);
    }

    expect(Programado::where('campana_id', $c->id)->where('estado', EstadoProgramado::Fallido)->count())->toBe(5)
        ->and($c->fresh()->estado)->toBe(EstadoCampana::Pausada)
        ->and($c->fresh()->motivo_pausa)->toBe('fallas')
        ->and(Bitacora::where('tipo', 'campana_pausada')->count())->toBe(1);

    $this->artisan('envios:programados');
    expect(Programado::where('campana_id', $c->id)->where('estado', EstadoProgramado::Fallido)->count())->toBe(5);
});

it('un envío bueno en medio reinicia la cuenta de fallas', function () {
    $c = crearCampana(filasCampana(3));
    $c->update(['fallas_seguidas' => 4]);

    $this->artisan('envios:programados');

    expect($c->fresh()->fallas_seguidas)->toBe(0)->and($c->fresh()->estado)->toBe(EstadoCampana::Activa);
});

it('detecta el número en la respuesta y la corrección manual manda', function () {
    $c = crearCampana(filasCampana(1));
    $this->artisan('envios:programados');
    $cc = CampanaContacto::where('campana_id', $c->id)->firstOrFail();

    $this->travel(5)->minutes();
    entrante($cc->contacto, 'el gerente es Juan, 310.123.4567');
    expect($cc->fresh()->numero)->toBe('3101234567')->and($cc->fresh()->dioNumero())->toBeTrue();

    entrarA($this->espacio)->post("/campanas/contactos/{$cc->id}/numero", ['dio' => false])->assertRedirect();
    expect($cc->fresh()->dioNumero())->toBeFalse();

    $detalle = app(ResultadoCampana::class)->detalle($c->fresh());
    $v = collect($detalle['variantes'])->firstWhere('variante', $cc->variante);
    expect($v['respondieron'])->toBe(1)->and($v['dieron_numero'])->toBe(0)->and($v['muestra_chica'])->toBeTrue();
});

it('dice cuál gana solo con 10 o más enviados por plantilla y 10 puntos de diferencia', function () {
    $v = fn ($var, $env, $num) => ['variante' => $var, 'enviados' => $env, 'dieron_numero' => $num, 'muestra_chica' => $env < 10];

    expect(ResultadoCampana::ganadora([$v('A', 9, 9), $v('B', 20, 0)]))->toBeNull()
        ->and(ResultadoCampana::ganadora([$v('A', 20, 5), $v('B', 20, 4)]))->toBeNull()
        ->and(ResultadoCampana::ganadora([$v('A', 20, 3), $v('B', 20, 9)]))->toContain('plantilla B')->toContain('9 de 20');
});

it('muestra la lista, el detalle y el CSV de ejemplo', function () {
    $c = crearCampana(filasCampana(4));

    entrarA($this->espacio)->get('/campanas')->assertOk();
    entrarA($this->espacio)->get("/campanas/{$c->id}")->assertOk();
    expect(entrarA($this->espacio)->get('/campanas/ejemplo.csv')->assertOk()->streamedContent())->toContain('empresa,telefono,ciudad,departamento');
});
