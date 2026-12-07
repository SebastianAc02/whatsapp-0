<?php

use App\Acciones\RecibirMensaje;
use App\Enums\EstadoProgramado;
use App\Models\Campana;
use App\Models\CampanaContacto;
use App\Models\Contacto;
use App\Models\EventoRecibido;
use App\Models\Programado;
use App\WhatsApp\MensajeEntrante;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    // Martes 2026-12-08, 10:00 en Bogotá.
    $this->travelTo(CarbonImmutable::parse('2026-12-08 10:00', 'America/Bogota'));
    $this->espacio = espacio(['conectado' => true]);
});

function listaLlamar(string $numeros, array $extra = []): Campana
{
    entrarA(test()->espacio)->post('/listas', [
        'tipo' => 'llamar', 'fuente' => 'texto', 'numeros' => $numeros,
        'plantilla_a' => '{nombre}, te llamé dos veces. ¿Te puedo llamar ahora?', ...$extra,
    ])->assertRedirect()->assertSessionHasNoErrors();

    return Campana::latest('id')->firstOrFail();
}

it('arma la lista de llamar hoy con números pegados, sin programar nada todavía', function () {
    $c = listaLlamar("Ing. Duber Pérez, 310 555 1234\n3105551235\n");

    expect($c->tipo->value)->toBe('llamar')
        ->and($c->contactos()->count())->toBe(2)
        ->and(Programado::count())->toBe(0)
        ->and(Contacto::firstWhere('telefono', '573105551234')->saludo)->toBe('Duber');
    entrarA($this->espacio)->get("/listas/{$c->id}")->assertOk()
        ->assertInertia(fn ($p) => $p->component('lista')->has('filas', 2)->where('filas.0.estado', 'pendiente')->where('boton.evento', 'dos_llamadas_sin_respuesta'));
});

it('"No contestó" entra por la puerta de eventos y el texto de la lista sale en el siguiente minuto', function () {
    $c = listaLlamar('Duber, 3105551234');
    $cc = CampanaContacto::firstOrFail();

    entrarA($this->espacio)->post("/listas/contactos/{$cc->id}/marcar")->assertSessionHas('ok');

    $p = Programado::sole();
    expect($p->texto)->toBe('Duber, te llamé dos veces. ¿Te puedo llamar ahora?')
        ->and($p->campana_id)->toBe($c->id)
        ->and($p->sale_a->diffInSeconds(now()))->toBeLessThanOrEqual(11)
        ->and(EventoRecibido::sole()->only(['evento', 'fuente', 'resultado']))->toBe(['evento' => 'dos_llamadas_sin_respuesta', 'fuente' => 'boton', 'resultado' => 'programado']);

    $this->travel(1)->minutes();
    $this->artisan('envios:programados')->assertSuccessful();
    expect(gateway()->enviados)->toHaveCount(1)->and($cc->fresh()->enviado_en)->not->toBeNull();
    entrarA($this->espacio)->get("/listas/{$c->id}")->assertInertia(fn ($p) => $p->where('filas.0.estado', 'enviado'));
});

it('un segundo toque no programa otro mensaje', function () {
    listaLlamar('3105551234');
    $cc = CampanaContacto::firstOrFail();

    entrarA($this->espacio)->post("/listas/contactos/{$cc->id}/marcar");
    entrarA($this->espacio)->post("/listas/contactos/{$cc->id}/marcar")->assertSessionHas('error');

    expect(Programado::count())->toBe(1);
});

it('deshacer cancela el mensaje y la fila vuelve a tener su botón', function () {
    $c = listaLlamar('3105551234', ['plantilla_a' => 'Te llamé. ¿Hablamos?']);
    $cc = CampanaContacto::firstOrFail();
    entrarA($this->espacio)->post("/listas/contactos/{$cc->id}/marcar");

    entrarA($this->espacio)->post("/listas/contactos/{$cc->id}/deshacer")->assertSessionHas('ok');

    expect(Programado::sole()->estado)->toBe(EstadoProgramado::Cancelado)->and($cc->fresh()->programado_id)->toBeNull();
    $this->travel(2)->minutes();
    $this->artisan('envios:programados');
    expect(gateway()->enviados)->toBe([]);
    entrarA($this->espacio)->get("/listas/{$c->id}")->assertInertia(fn ($p) => $p->where('filas.0.estado', 'pendiente'));
});

it('si responde, la fila dice que respondió y ya no sale nada', function () {
    $c = listaLlamar('3105551234');
    $cc = CampanaContacto::with('contacto')->firstOrFail();
    $this->travel(1)->minutes();
    app(RecibirMensaje::class)->handle($this->espacio, new MensajeEntrante($this->espacio->instancia, $cc->contacto->telefono, false, 'Ya te devuelvo la llamada', 'IN1', CarbonImmutable::now()));

    entrarA($this->espacio)->post("/listas/contactos/{$cc->id}/marcar")->assertSessionHas('error', 'Ya respondió: no sale nada más.');

    expect(Programado::count())->toBe(0);
    entrarA($this->espacio)->get("/listas/{$c->id}")->assertInertia(fn ($p) => $p->where('filas.0.estado', 'respondio'));
});

it('on hold usa su botón y su texto', function () {
    entrarA($this->espacio)->post('/listas', [
        'tipo' => 'on_hold', 'fuente' => 'texto', 'numeros' => 'Rosa, 3105551234',
        'plantilla_a' => 'Hola {nombre}, te dejo en mi radar.',
    ])->assertSessionHasNoErrors();

    entrarA($this->espacio)->post('/listas/contactos/'.CampanaContacto::firstOrFail()->id.'/marcar');

    expect(Programado::sole()->texto)->toBe('Hola Rosa, te dejo en mi radar.')
        ->and(EventoRecibido::sole()->evento)->toBe('paso_a_on_hold');
});

it('sin nombre, el saludo se omite sin dejar "Hola ,"', function () {
    entrarA($this->espacio)->post('/listas', [
        'tipo' => 'on_hold', 'fuente' => 'texto', 'numeros' => '3105551234',
        'plantilla_a' => 'Hola {nombre}, te dejo en mi radar.',
    ]);
    entrarA($this->espacio)->post('/listas/contactos/'.CampanaContacto::firstOrFail()->id.'/marcar');

    expect(Programado::sole()->texto)->toBe('Te dejo en mi radar.');
});

it('elige de los contactos y respeta el saludo corregido a mano', function () {
    $a = contacto($this->espacio, ['nombre' => 'Sur Net'], ['nombre' => 'DUBER WIFI MAX', 'telefono' => '573105551234']);
    $b = contacto($this->espacio, ['nombre' => 'Red Andina'], ['nombre' => 'Ing. Carlos', 'telefono' => '573105551235']);

    entrarA($this->espacio)->post('/listas', [
        'tipo' => 'llamar', 'fuente' => 'contactos', 'contactos' => [$a->id, $b->id],
        'plantilla_a' => '{nombre}, ¿te llamo?', 'saludos' => ['573105551235' => 'Carlitos'],
    ])->assertSessionHasNoErrors();

    expect($a->fresh()->saludo)->toBe('Duber')->and($b->fresh()->saludo)->toBe('Carlitos')
        ->and(Contacto::count())->toBe(2);
});

it('revisar con números pegados dice por qué descarta cada uno', function () {
    entrarA($this->espacio)->post('/listas/revisar', [
        'tipo' => 'llamar', 'fuente' => 'texto',
        'numeros' => "3105551234\n31055512345\n310555123\nabc\n310 555 1234\n+1 415 555 2671\n601 234 5678",
    ])->assertOk()->assertInertia(fn ($p) => $p->component('lista-nueva')
        ->has('revision.listos', 3)
        ->where('revision.descartados.0.motivo', 'Le sobra un dígito: en Colombia son 10.')
        ->where('revision.descartados.1.motivo', 'Le falta un dígito: en Colombia son 10.')
        ->where('revision.descartados.2.motivo', 'No tiene números.')
        ->where('revision.descartados.3.motivo', 'Número repetido (igual a la fila 1)'));

    expect(Contacto::count())->toBe(0);
});

it('no deja crear una lista con una variable que no existe', function () {
    entrarA($this->espacio)->post('/listas', [
        'tipo' => 'llamar', 'fuente' => 'texto', 'numeros' => '3105551234', 'plantilla_a' => 'Hola {gerente}',
    ])->assertSessionHasErrors(['plantilla_a' => '{gerente} no existe. Puedes usar {nombre}, {empresa}, {ciudad} y {departamento}.']);

    expect(Campana::count())->toBe(0);
});

it('un archivo que no es CSV y un CSV vacío se explican en palabras', function () {
    entrarA($this->espacio)->post('/listas/revisar', ['tipo' => 'pbx', 'fuente' => 'csv', 'archivo' => UploadedFile::fake()->create('foto.png', 10, 'image/png')])
        ->assertSessionHasErrors(['archivo' => 'Ese archivo no es un CSV. En Excel: Archivo, Guardar como, CSV.']);

    entrarA($this->espacio)->post('/listas/revisar', ['tipo' => 'pbx', 'fuente' => 'csv', 'archivo' => UploadedFile::fake()->createWithContent('vacia.csv', "empresa,telefono\n")])
        ->assertOk()->assertInertia(fn ($p) => $p->has('revision.listos', 0)->has('revision.descartados', 0));
});

it('lee un CSV en Latin-1 con tildes y ñ, columnas en otro orden y punto y coma', function () {
    $csv = mb_convert_encoding("telefono;departamento;empresa;nombre;ciudad\n3105551234;Nariño;Peña Net;Begoña Ruiz;Túquerres\n", 'Windows-1252', 'UTF-8');

    entrarA($this->espacio)->post('/listas', [
        'tipo' => 'pbx', 'fuente' => 'csv', 'archivo' => UploadedFile::fake()->createWithContent('lista.csv', $csv),
        'plantilla_a' => 'Hola, busco al gerente de {empresa} en {ciudad}, {departamento}.', 'ritmo' => 'normal',
    ])->assertSessionHasNoErrors();

    $c = Contacto::with('cuenta')->sole();
    expect($c->cuenta->nombre)->toBe('Peña Net')->and($c->saludo)->toBe('Begoña')
        ->and(Programado::sole()->texto)->toBe('Hola, busco al gerente de Peña Net en Túquerres, Nariño.');
});

it('quita los emojis del nombre que trae el CSV', function () {
    entrarA($this->espacio)->post('/listas', [
        'tipo' => 'llamar', 'fuente' => 'csv', 'archivo' => UploadedFile::fake()->createWithContent('l.csv', "empresa,nombre,telefono\nSur Net,Duber 🔥😀 Pérez,3105551234\n"),
        'plantilla_a' => '{nombre}, ¿te llamo?',
    ])->assertSessionHasNoErrors();

    expect(Contacto::sole()->nombre)->toBe('Duber Pérez');
});

it('crea la lista con las filas que juntó el asistente y el nombre que escribió el dueño', function () {
    entrarA($this->espacio)->post('/listas', [
        'tipo' => 'llamar', 'fuente' => 'filas', 'nombre' => 'Gerentes Nariño',
        'filas' => [
            ['telefono' => '+573105551234', 'nombre' => 'Duber Pérez', 'empresa' => 'Red Andina', 'ciudad' => 'Pasto', 'departamento' => 'Nariño'],
            ['telefono' => '+573105551234', 'nombre' => 'Otra vez'],
            ['telefono' => '+14155552671', 'nombre' => ''],
            ['telefono' => '3105551235'],
        ],
        'plantilla_a' => '{nombre}, ¿te llamo?',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $c = Campana::latest('id')->firstOrFail();
    expect($c->nombre)->toBe('Gerentes Nariño')
        ->and($c->contactos()->count())->toBe(3)
        ->and($c->rechazadas)->toHaveCount(1)
        ->and(Contacto::firstWhere('telefono', '573105551234')->cuenta->ciudad)->toBe('Pasto');
});

it('sin filas no deja crear la lista', function () {
    entrarA($this->espacio)->post('/listas', ['tipo' => 'llamar', 'fuente' => 'filas', 'filas' => [], 'plantilla_a' => 'Hola'])
        ->assertSessionHasErrors(['filas' => 'Agrega al menos un número.']);
});
