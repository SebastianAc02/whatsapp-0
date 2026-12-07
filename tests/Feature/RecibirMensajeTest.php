<?php

use App\Enums\Direccion;
use App\Enums\Origen;
use App\Models\Bitacora;
use App\Models\Espacio;
use App\Models\Toque;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->espacio = Espacio::factory()->create(['numero' => '573101234567', 'instancia' => 'w0-573101234567']);
    $this->headers = ['X-Webhook-Secret' => $this->espacio->webhook_secret];
});

function payloadDe(string $fixture, string $jid, string $texto, bool $deMi = false): array
{
    $p = fixture($fixture);
    $p['data']['key']['remoteJid'] = $jid;
    $p['data']['key']['fromMe'] = $deMi;
    $p['data']['message'] = ['conversation' => $texto];

    return $p;
}

it('no guarda nada de un número fuera de la lista', function () {
    Log::spy();

    $this->postJson('/webhook/w0-573101234567', payloadDe('messages-upsert.json', '573009999999@s.whatsapp.net', 'hola'), $this->headers)->assertOk();

    expect(Toque::withoutGlobalScopes()->count())->toBe(0)
        ->and(Bitacora::withoutGlobalScopes()->where('tipo', 'mensaje_descartado')->count())->toBe(1)
        ->and(json_encode(Bitacora::withoutGlobalScopes()->first()->detalle))->not->toContain('573009999999')->not->toContain('hola');
    Log::shouldNotHaveReceived('info');
    Log::shouldNotHaveReceived('debug');
});

it('tampoco guarda lo que el vendedor escribe a alguien fuera de la lista', function () {
    $this->postJson('/webhook/w0-573101234567', payloadDe('messages-upsert-de-mi.json', '573008888888@s.whatsapp.net', 'te mando la propuesta', true), $this->headers)->assertOk();

    expect(Toque::withoutGlobalScopes()->count())->toBe(0);
    $todo = json_encode(Bitacora::withoutGlobalScopes()->get()->toArray());
    expect($todo)->not->toContain('573008888888')->not->toContain('propuesta');
});

it('ninguna tabla guarda el número de fuera de la lista', function () {
    $this->postJson('/webhook/w0-573101234567', payloadDe('messages-upsert.json', '573007777777@s.whatsapp.net', 'secreto'), $this->headers);

    foreach (['cuentas', 'contactos', 'toques', 'eventos_recibidos', 'programados', 'bitacora'] as $tabla) {
        expect(json_encode(DB::table($tabla)->get()))->not->toContain('573007777777')->not->toContain('secreto');
    }
});

it('rechaza el webhook sin el secreto', function () {
    $this->postJson('/webhook/w0-573101234567', fixture('messages-upsert.json'), ['X-Webhook-Secret' => 'otro'])->assertUnauthorized();
    expect(Bitacora::withoutGlobalScopes()->count())->toBe(0);
});

it('un entrante de la lista crea un toque con el texto exacto', function () {
    contacto($this->espacio, [], ['telefono' => '573151112233']);

    $this->postJson('/webhook/w0-573101234567', fixture('messages-upsert.json'), $this->headers)->assertJson(['registrado' => true]);

    $t = Toque::withoutGlobalScopes()->sole();
    expect($t->direccion)->toBe(Direccion::Entra)->and($t->texto)->toBe('Hola, sí, llámame en 10 minutos');
});

it('lo que mando desde el celular a un contacto de la lista queda con origen celular', function () {
    contacto($this->espacio, [], ['telefono' => '573151112233']);

    $this->postJson('/webhook/w0-573101234567', fixture('messages-upsert-de-mi.json'), $this->headers);

    $t = Toque::withoutGlobalScopes()->sole();
    expect($t->direccion)->toBe(Direccion::Sale)->and($t->origen)->toBe(Origen::Celular);
});

it('el mismo idMensaje dos veces deja una sola fila', function () {
    contacto($this->espacio, [], ['telefono' => '573151112233']);

    $this->postJson('/webhook/w0-573101234567', fixture('messages-upsert.json'), $this->headers);
    $this->postJson('/webhook/w0-573101234567', fixture('messages-upsert.json'), $this->headers)->assertJson(['registrado' => false]);

    expect(Toque::withoutGlobalScopes()->count())->toBe(1);
});

it('un @lid con teléfono alterno se registra y sin él se descarta', function () {
    contacto($this->espacio, [], ['telefono' => '573151112233']);
    $payload = fixture('messages-upsert-lid.json');

    $this->postJson('/webhook/w0-573101234567', $payload, $this->headers)->assertJson(['registrado' => true]);

    unset($payload['data']['key']['remoteJidAlt']);
    $payload['data']['key']['id'] = 'OTRO-ID';
    $this->postJson('/webhook/w0-573101234567', $payload, $this->headers)->assertJson(['registrado' => false]);
    expect(Toque::withoutGlobalScopes()->count())->toBe(1);
});

it('el connection.update marca el espacio como conectado', function () {
    $this->espacio->update(['conectado' => false]);

    $this->postJson('/webhook/w0-573101234567', fixture('connection-update.json'), $this->headers)->assertOk();

    expect($this->espacio->fresh()->conectado)->toBeTrue();
});
