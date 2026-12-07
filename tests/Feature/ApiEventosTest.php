<?php

use App\Models\Espacio;
use App\Models\EventoRecibido;

it('sin token da 401', function () {
    $this->postJson('/api/eventos', ['evento' => 'x', 'telefono' => '573151112233', 'fuente' => 'crm'])->assertUnauthorized();
    $this->postJson('/api/eventos', ['evento' => 'x', 'telefono' => '573151112233', 'fuente' => 'crm'], ['Authorization' => 'Bearer malo'])->assertUnauthorized();
});

it('con token responde 202 con el resultado y guarda en su espacio', function () {
    $e = Espacio::factory()->create();
    $otro = Espacio::factory()->create();

    $this->postJson('/api/eventos', ['evento' => 'paso_a_on_hold', 'telefono' => '573009999999', 'fuente' => 'crm', 'id_externo' => 'a1'], ['Authorization' => "Bearer {$e->api_token}"])
        ->assertStatus(202)
        ->assertJson(['resultado' => 'sin_contacto']);

    expect(EventoRecibido::withoutGlobalScopes()->sole()->espacio_id)->toBe($e->id);
});

it('valida el nombre del evento', function () {
    $e = Espacio::factory()->create();
    $this->postJson('/api/eventos', ['evento' => 'Pasó a On Hold', 'telefono' => '1', 'fuente' => 'crm'], ['Authorization' => "Bearer {$e->api_token}"])
        ->assertUnprocessable();
});
