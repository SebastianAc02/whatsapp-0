<?php

use App\Acciones\TraerHistorial;
use App\Enums\Direccion;
use App\Models\Toque;
use App\WhatsApp\EvolutionGateway;
use App\WhatsApp\WhatsAppGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

it('con el fixture crea toques solo de ese contacto, sin duplicar y sin pedir otro chat', function () {
    Http::preventStrayRequests();
    Http::fake(['*/chat/findMessages/*' => Http::response(fixture('historial-chat.json'))]);
    app()->instance(WhatsAppGateway::class, new EvolutionGateway);
    $e = espacio();
    $c = contacto($e, [], ['telefono' => '573151112233']);

    expect(app(TraerHistorial::class)->handle($c))->toBe(2)
        ->and(app(TraerHistorial::class)->handle($c))->toBe(0)
        ->and(Toque::count())->toBe(2)
        ->and(Toque::pluck('texto')->implode(' '))->not->toContain('otro chat');
    Http::assertSent(fn (Request $r) => $r['where']['key']['remoteJid'] === '573151112233@s.whatsapp.net');
    Http::assertNotSent(fn (Request $r) => str_contains(json_encode($r->data()), '573001112222'));
});

it('lee el .txt exportado del chat y no duplica al subirlo dos veces', function () {
    $e = espacio();
    $c = contacto($e, [], ['nombre' => 'Carlos']);
    $txt = "7/12/26, 10:15 a. m. - Sebastián: Carlos, ¿te puedo llamar ahora?\n"
        ."7/12/26, 10:20 a. m. - Carlos Pérez: Sí, en 10 minutos\n"
        ."y te paso el correo\n"
        ."[8/12/26, 3:05:10 p. m.] Carlos Pérez: Listo\n";

    $subir = fn () => entrarA($e)->post("/contactos/{$c->id}/historial", [
        'archivo' => UploadedFile::fake()->createWithContent('chat.txt', $txt), 'autor' => 'Carlos',
    ])->assertSessionHas('ok');
    $subir();
    $subir();

    $toques = Toque::orderBy('enviado_en')->get();
    expect($toques)->toHaveCount(3)
        ->and($toques[0]->direccion)->toBe(Direccion::Sale)
        ->and($toques[1]->direccion)->toBe(Direccion::Entra)
        ->and($toques[1]->texto)->toBe("Sí, en 10 minutos\ny te paso el correo")
        ->and($toques[2]->enviado_en->setTimezone('America/Bogota')->format('Y-m-d H:i'))->toBe('2026-12-08 15:05');
});
