<?php

use App\Acciones\MisDatos;
use App\Models\Contacto;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->espacio = espacio());

it('trae el nombre de perfil para llenar "Guardar como"', function () {
    entrarA($this->espacio)->postJson('/contactos/perfil', ['telefono' => '+57 310 555 1234'])
        ->assertOk()
        ->assertExactJson(['tiene_whatsapp' => true, 'nombre' => 'Juan Gómez']);

    expect(gateway()->perfilesPedidos)->toBe(['573105551234']);
});

it('avisa cuando el número no tiene WhatsApp', function () {
    entrarA($this->espacio)->postJson('/contactos/perfil', ['telefono' => '3105550000'])
        ->assertExactJson(['tiene_whatsapp' => false, 'nombre' => null]);
});

it('con un número inválido no le pregunta a WhatsApp', function () {
    entrarA($this->espacio)->postJson('/contactos/perfil', ['telefono' => '12345'])
        ->assertExactJson(['tiene_whatsapp' => null, 'nombre' => null]);

    expect(gateway()->perfilesPedidos)->toBe([]);
});

it('la consulta no guarda nada', function () {
    $contar = fn () => collect(MisDatos::TABLAS)->mapWithKeys(fn (string $t) => [$t => DB::table($t)->count()])->all();
    $antes = $contar();

    entrarA($this->espacio)->postJson('/contactos/perfil', ['telefono' => '3105551234'])->assertOk();

    expect($contar())->toBe($antes);
});

it('tiene tope de 30 consultas por minuto', function () {
    $sesion = entrarA($this->espacio);
    foreach (range(1, 30) as $i) {
        $sesion->postJson('/contactos/perfil', ['telefono' => '3105551234'])->assertOk();
    }

    $sesion->postJson('/contactos/perfil', ['telefono' => '3105551234'])->assertTooManyRequests();
});

it('guarda el contacto con lo que diga "Guardar como"', function () {
    entrarA($this->espacio)->post('/contactos', ['telefono' => '3105551234', 'nombre' => 'Juan Gómez - Sur Net Pasto']);

    expect(Contacto::sole()->nombre)->toBe('Juan Gómez - Sur Net Pasto');
});
