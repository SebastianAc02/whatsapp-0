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

function csvCampana(array $filas, string $nombre = 'lista.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nombre, "empresa,telefono,ciudad,departamento\n".implode("\n", $filas));
}

function filasCampana(int $n): array
{
    return array_map(fn ($i) => "ISP {$i},310".str_pad((string) $i, 7, '0', STR_PAD_LEFT).',Cúcuta,Norte de Santander', range(1, $n));
}

function crearCampana(array $filas, array $datos = []): Campana
{
    entrarA(test()->espacio)->post('/listas', array_merge([
        'tipo' => 'pbx', 'fuente' => 'csv',
        'plantilla_a' => 'Hola, ¿me regalas el número del gerente de {empresa}?',
        'plantilla_b' => 'Buenas, busco al gerente de {empresa} en {ciudad}.', 'ritmo' => 'normal',
        'archivo' => csvCampana($filas, $datos['archivo_nombre'] ?? 'PBX diciembre.csv'),
    ], array_diff_key($datos, ['archivo_nombre' => 1])))->assertRedirect()->assertSessionHasNoErrors();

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
    $c = crearCampana(['Uno,3101111111,Cali,Valle', 'Dos,hola,Cali,Valle', 'Tres,310 111 1111,Cali,Valle', 'Cuatro,3109999999,Cali,Valle', ',3102222222,Cali,Valle'], ['archivo_nombre' => 'nueva.csv']);

    $motivos = collect($c->rechazadas)->pluck('motivo', 'fila');
    expect($c->contactos()->count())->toBe(1)
        ->and($motivos[2])->toBe('No tiene números.')
        ->and($motivos[3])->toContain('repetido')
        ->and($motivos[4])->toContain('PBX diciembre')
        ->and($motivos[5])->toBe('Falta la empresa (los textos de PBX la usan)');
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
    entrarA($this->espacio)->post("/listas/{$c->id}/pausar")->assertRedirect();

    $this->artisan('envios:programados');
    expect(Toque::count())->toBe(0);

    entrarA($this->espacio)->post("/listas/{$c->id}/reanudar")->assertRedirect();
    $this->artisan('envios:programados');
    expect(Toque::count())->toBe(1);
});

it('cancelar deja los pendientes cancelados', function () {
    $c = crearCampana(filasCampana(3));
    entrarA($this->espacio)->post("/listas/{$c->id}/cancelar")->assertRedirect();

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

    entrarA($this->espacio)->post("/listas/contactos/{$cc->id}/numero", ['dio' => false])->assertRedirect();
    expect($cc->fresh()->dioNumero())->toBeFalse();

    $lista = app(ResultadoCampana::class)->listas(false)[0];
    expect($lista['resultado'])->toContain('0 de 1 dieron número')->and($lista['numeros'])->toHaveCount(0);
});

it('el resultado va en una frase y dice cuál gana solo con 10 o más envíos y 10 puntos de diferencia', function () {
    $t = fn ($v, $env, $num) => ['variante' => $v, 'enviados' => $env, 'dieron_numero' => $num];

    expect(ResultadoCampana::frase([$t('A', 40, 5), $t('B', 9, 9)]))->toBe('Texto 1: 5 de 40 dieron número. Texto 2: 9 de 9 dieron número. Aún pocos envíos para comparar.')
        ->and(ResultadoCampana::frase([$t('A', 20, 5), $t('B', 20, 4)]))->not->toContain('ganando')
        ->and(ResultadoCampana::frase([$t('A', 20, 3), $t('B', 20, 9)]))->toContain('Va ganando el texto 2')->toContain('no un test estadístico');
});

it('con un solo texto todos reciben el texto 1', function () {
    $c = crearCampana(filasCampana(5), ['plantilla_b' => '']);

    expect(CampanaContacto::where('campana_id', $c->id)->where('variante', 'A')->count())->toBe(5);
});

it('revisar dice cuántos están listos y cuántos se descartan sin guardar nada', function () {
    entrarA($this->espacio)->post('/listas/revisar', ['tipo' => 'pbx', 'fuente' => 'csv', 'archivo' => csvCampana(['Uno,3101111111,Cali,Valle', 'Dos,hola,Cali,Valle'])])
        ->assertOk()->assertInertia(fn ($p) => $p->component('lista-nueva')->has('revision.listos', 1)->has('revision.descartados', 1)->has('revision.termina.normal'));

    expect(Contacto::count())->toBe(0)->and(Campana::count())->toBe(0);
});

it('muestra el asistente, la lista en curso en Inicio y el CSV de ejemplo', function () {
    crearCampana(filasCampana(4));

    entrarA($this->espacio)->get('/listas/nueva')->assertOk();
    expect(app(ResultadoCampana::class)->listas(true))->toHaveCount(1)
        ->and(entrarA($this->espacio)->get('/listas/ejemplo.csv')->assertOk()->streamedContent())->toContain('empresa,nombre,telefono,ciudad,departamento');
});
