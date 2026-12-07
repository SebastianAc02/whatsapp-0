<?php

use App\Models\Espacio;
use App\WhatsApp\EstadoConexion;
use App\WhatsApp\EvolutionGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Http::preventStrayRequests();
    Sleep::fake();
    $this->espacio = Espacio::factory()->create(['numero' => '573101234567', 'instancia' => 'w0-573101234567']);
    $this->gw = new EvolutionGateway;
});

it('crea la instancia sin historial ni grupos y devuelve el QR', function () {
    Http::fake([
        'evolution.test/instance/connectionState/*' => Http::response(['message' => 'not found'], 404),
        'evolution.test/instance/create' => Http::response(['qrcode' => ['base64' => 'data:image/png;base64,QR']], 201),
    ]);

    expect($this->gw->conectar($this->espacio))->toBe('data:image/png;base64,QR');

    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/instance/create')
        && $r['syncFullHistory'] === false
        && $r['groupsIgnore'] === true
        && $r['webhook']['headers']['X-Webhook-Secret'] === $this->espacio->webhook_secret
        && $r->header('apikey')[0] === 'clave-de-prueba');
});

it('envía number y text y devuelve key.id', function () {
    Http::fake(['evolution.test/message/sendText/*' => Http::response(['key' => ['id' => 'ABC123']], 201)]);

    expect($this->gw->enviar($this->espacio, '573151112233', 'hola'))->toBe('ABC123');

    Http::assertSent(fn (Request $r) => $r['number'] === '573151112233' && $r['text'] === 'hola');
});

it('lanza RequestException con un 500 después de reintentar', function () {
    Http::fake(['evolution.test/*' => Http::response('error', 500)]);

    expect(fn () => $this->gw->enviar($this->espacio, '573151112233', 'hola'))->toThrow(RequestException::class);

    Http::assertSentCount(2);
});

it('lee un entrante normal', function () {
    $m = $this->gw->leerWebhook(fixture('messages-upsert.json'));

    expect($m->telefono)->toBe('573151112233')
        ->and($m->deMi)->toBeFalse()
        ->and($m->texto)->toBe('Hola, sí, llámame en 10 minutos')
        ->and($m->idMensaje)->toBe('3EB0A1B2C3D4E5F60718')
        ->and($m->instancia)->toBe('w0-573101234567');
});

it('lee un mensaje mío', function () {
    $m = $this->gw->leerWebhook(fixture('messages-upsert-de-mi.json'));

    expect($m->deMi)->toBeTrue()->and($m->texto)->toBe('Carlos, quedo atento a tu llamada.');
});

it('resuelve el @lid con el teléfono alterno o da null', function () {
    $payload = fixture('messages-upsert-lid.json');
    expect($this->gw->leerWebhook($payload)->telefono)->toBe('573151112233');

    unset($payload['data']['key']['remoteJidAlt']);
    expect($this->gw->leerWebhook($payload)->telefono)->toBeNull();
});

it('lee el estado de conexión del webhook', function () {
    expect($this->gw->leerConexion(fixture('connection-update.json')))->toBe(EstadoConexion::Conectado)
        ->and($this->gw->leerWebhook(fixture('connection-update.json')))->toBeNull();
});

it('pregunta el perfil con whatsappNumbers y lee existe y nombre', function () {
    Http::fake(['evolution.test/chat/whatsappNumbers/*' => Http::sequence()
        ->push([['exists' => true, 'jid' => '573105551234@s.whatsapp.net', 'number' => '573105551234', 'name' => 'Juan Gómez']])
        ->push([['exists' => true, 'jid' => '573105551234@s.whatsapp.net', 'number' => '573105551234']])
        ->push([['exists' => false, 'jid' => '573105550000@s.whatsapp.net', 'number' => '573105550000']]),
    ]);

    $conNombre = $this->gw->perfil($this->espacio, '573105551234');
    $sinNombre = $this->gw->perfil($this->espacio, '573105551234');
    $sinWhatsApp = $this->gw->perfil($this->espacio, '573105550000');

    expect($conNombre->tieneWhatsApp)->toBeTrue()->and($conNombre->nombre)->toBe('Juan Gómez')
        ->and($sinNombre->nombre)->toBeNull()
        ->and($sinWhatsApp->tieneWhatsApp)->toBeFalse();
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/chat/whatsappNumbers/w0-573101234567') && $r['numbers'] === ['573105551234']);
});
