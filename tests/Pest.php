<?php

use App\Models\Contacto;
use App\Models\Cuenta;
use App\Models\Espacio;
use App\WhatsApp\FakeGateway;
use App\WhatsApp\WhatsAppGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

/**
 * Crea un espacio y lo deja como el actual.
 */
function espacio(array $atributos = []): Espacio
{
    $e = Espacio::factory()->create($atributos);
    Context::add('espacio_id', $e->id);

    return $e;
}

function contacto(Espacio $e, array $cuenta = [], array $contacto = []): Contacto
{
    $c = Cuenta::factory()->create(array_merge(['espacio_id' => $e->id], $cuenta));

    return Contacto::factory()->create(array_merge(['espacio_id' => $e->id, 'cuenta_id' => $c->id], $contacto));
}

function fixture(string $nombre): array
{
    return json_decode((string) file_get_contents(__DIR__.'/Fixtures/evolution/'.$nombre), true);
}

function gateway(): FakeGateway
{
    return app(WhatsAppGateway::class);
}

/**
 * Deja la sesión dentro del espacio para las pruebas de rutas protegidas.
 */
function entrarA(Espacio $e): TestCase
{
    return test()->withSession(['espacio_id' => $e->id]);
}
