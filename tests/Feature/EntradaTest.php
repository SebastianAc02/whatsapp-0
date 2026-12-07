<?php

use App\Enums\Direccion;
use App\Models\Contacto;
use App\Models\Espacio;
use App\Models\Regla;
use App\Models\Toque;
use App\WhatsApp\EstadoConexion;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('un número nuevo crea el espacio con token y muestra el QR', function () {
    gateway()->estado = EstadoConexion::EsperandoQr;

    $this->post('/conectar', ['numero' => '310 123 4567'])->assertRedirect('/conectar/estado');
    $this->get('/conectar/estado')->assertInertia(fn (Assert $p) => $p->component('conectar')->where('paso', 'qr')->has('qr'));

    $espacio = Espacio::firstWhere('numero', '573101234567');
    expect($espacio)->not->toBeNull()->and(strlen($espacio->api_token))->toBe(48);
});

it('al quedar conectado deja la sesión y entra', function () {
    $this->post('/conectar', ['numero' => '573101234567']);

    $this->get('/conectar/estado')->assertRedirect('/');
    $this->get('/contactos')->assertOk();
    expect(Espacio::first()->conectado)->toBeTrue();
});

it('un número ya conectado pide código y no entra solo por estar conectado', function () {
    Espacio::factory()->create(['numero' => '573101234567', 'conectado' => true]);

    $this->post('/conectar', ['numero' => '573101234567']);
    $this->get('/conectar/estado')->assertInertia(fn (Assert $p) => $p->where('paso', 'codigo'));
    $this->get('/contactos')->assertRedirect('/conectar');
});

function codigoEnviado(): string
{
    preg_match('/\d{6}/', end(gateway()->enviados)['texto'], $m);

    return $m[0];
}

it('manda un código de 6 dígitos al propio número y con él entra', function () {
    Espacio::factory()->create(['numero' => '573101234567', 'conectado' => true]);
    $this->post('/conectar', ['numero' => '573101234567']);

    $this->post('/codigo')->assertRedirect('/conectar/estado');
    expect(gateway()->enviados[0]['telefono'])->toBe('573101234567');

    $this->post('/codigo/validar', ['codigo' => codigoEnviado()])->assertRedirect('/');
});

it('el sexto intento falla aunque el código sea bueno', function () {
    Espacio::factory()->create(['numero' => '573101234567', 'conectado' => true]);
    $this->post('/conectar', ['numero' => '573101234567']);
    $this->post('/codigo');
    $bueno = codigoEnviado();
    $malo = $bueno === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $i) {
        $this->post('/codigo/validar', ['codigo' => $malo])->assertSessionHasErrors('codigo');
    }
    $this->post('/codigo/validar', ['codigo' => $bueno])->assertSessionHasErrors('codigo');
});

it('a los 11 minutos el código ya no sirve', function () {
    Espacio::factory()->create(['numero' => '573101234567', 'conectado' => true]);
    $this->post('/conectar', ['numero' => '573101234567']);
    $this->post('/codigo');
    $bueno = codigoEnviado();

    $this->travel(11)->minutes();

    $this->post('/codigo/validar', ['codigo' => $bueno])->assertSessionHasErrors('codigo');
});

it('una ruta protegida sin sesión manda a conectar', function () {
    $this->get('/contactos')->assertRedirect('/conectar');
});

it('la entrada local no existe fuera de APP_ENV=local', function () {
    $this->get('/entrar-local')->assertNotFound();
});

it('la pantalla de conexión muestra el estado y el QR si se cayó', function () {
    $e = espacio();
    gateway()->estado = EstadoConexion::Desconectado;

    entrarA($e)->get('/conexion')->assertInertia(fn (Assert $p) => $p->component('conexion')->where('estado', 'desconectado')->has('qr'));
});

it('con el gateway falso se puede simular la respuesta de un contacto', function () {
    $e = espacio();
    $c = contacto($e);

    entrarA($e)->post("/contactos/{$c->id}/simular", ['texto' => 'Hola'])->assertSessionHas('ok');

    expect(Toque::sole()->direccion)->toBe(Direccion::Entra);
});

it('el seeder deja un espacio de prueba con contenido y se puede correr dos veces', function () {
    $this->seed();
    $this->seed();

    $e = Espacio::firstWhere('numero', DatabaseSeeder::NUMERO_PRUEBA);
    expect(Contacto::withoutGlobalScopes()->where('espacio_id', $e->id)->count())->toBe(4)
        ->and(Regla::withoutGlobalScopes()->where('espacio_id', $e->id)->where('activa', true)->count())->toBe(2);
});

it('la página de privacidad es pública', function () {
    $this->get('/privacidad')->assertOk()->assertInertia(fn ($p) => $p->component('privacidad'));
});
