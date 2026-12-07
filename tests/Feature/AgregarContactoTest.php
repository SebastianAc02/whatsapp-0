<?php

use App\Acciones\RecibirMensaje;
use App\Models\Contacto;
use App\Models\Toque;
use App\WhatsApp\MensajeEntrante;
use Carbon\CarbonImmutable;

beforeEach(fn () => $this->espacio = espacio());

it('agrega el número normalizado y abre su chat', function () {
    $r = entrarA($this->espacio)->post('/contactos', ['telefono' => '+57 310-555 1234', 'nombre' => 'Ana', 'empresa' => 'Red Sur', 'ciudad' => 'Pasto']);

    $c = Contacto::with('cuenta')->firstOrFail();
    $r->assertRedirect("/contactos/{$c->id}");
    expect($c->telefono)->toBe('573105551234')->and($c->cuenta->nombre)->toBe('Red Sur')->and($c->cuenta->ciudad)->toBe('Pasto');
});

it('un número repetido no crea otro contacto y abre el que existe', function () {
    $existente = contacto($this->espacio, [], ['telefono' => '573105551234']);

    entrarA($this->espacio)->post('/contactos', ['telefono' => '310 555 1234'])->assertRedirect("/contactos/{$existente->id}");

    expect(Contacto::count())->toBe(1);
});

it('rechaza un número inválido con su motivo', function () {
    entrarA($this->espacio)->post('/contactos', ['telefono' => '12345'])->assertSessionHasErrors(['telefono' => 'Ese número no parece válido para Colombia. Si es de otro país, escoge el país o escríbelo con +.']);

    expect(Contacto::count())->toBe(0);
});

it('el número agregado queda en la lista de trabajo y su respuesta se guarda', function () {
    entrarA($this->espacio)->post('/contactos', ['telefono' => '3105551234']);

    $guardado = app(RecibirMensaje::class)->handle($this->espacio, new MensajeEntrante($this->espacio->instancia, '573105551234', false, 'hola', 'X1', CarbonImmutable::now()));

    expect($guardado)->toBeTrue()->and(Toque::firstOrFail()->texto)->toBe('hola');
});

it('agrega un número de otro país como lo manda el selector', function () {
    entrarA($this->espacio)->post('/contactos', ['telefono' => '+1 4155552671']);

    expect(Contacto::sole()->telefono)->toBe('14155552671');
});
