<?php

use App\Dominio\Hallazgos;
use App\Enums\Direccion;
use App\Models\Contacto;
use App\Models\Espacio;
use Carbon\CarbonImmutable;

it('¿Te puedo llamar ahora? tiene pide_llamada', function () {
    $r = Hallazgos::rasgosDe(['texto' => '¿Te puedo llamar ahora?', 'en' => CarbonImmutable::now(), 'ciudad' => null, 'empresa' => 'X']);
    expect($r['pide_llamada'])->toBeTrue()->and($r['pide_reunion'])->toBeFalse();
});

function envios(Contacto $c, string $texto, int $n, int $respondidos, CarbonImmutable $en): void
{
    foreach (range(1, $n) as $i) {
        $otro = contacto(Espacio::find($c->espacio_id));
        toque($otro, Direccion::Sale, $en, ['texto' => $texto]);
        if ($i <= $respondidos) {
            toque($otro, Direccion::Entra, $en->addHour());
        }
    }
}

it('con 8 envíos en un grupo es muestra chica y no sale propuesta', function () {
    $e = espacio();
    $c = contacto($e);
    $en = CarbonImmutable::parse('2026-12-08 10:00', 'America/Bogota');
    envios($c, 'Carlos, ¿te puedo llamar ahora?', 8, 6, $en);
    envios($c, 'Carlos, te escribo por lo de ayer.', 20, 2, $en);

    $h = collect(Hallazgos::calcular())->firstWhere('rasgo', 'pide_llamada');
    expect($h['muestraChica'])->toBeTrue()
        ->and(collect(Hallazgos::propuestas())->filter(fn ($p) => str_contains($p, 'llamada')))->toBeEmpty();
});

it('con 20 y 20 envíos y 9 contra 3 sale una propuesta con el rasgo y los cuatro números', function () {
    $e = espacio();
    $c = contacto($e);
    $en = CarbonImmutable::parse('2026-12-08 10:00', 'America/Bogota');
    envios($c, 'Carlos, ¿te puedo llamar ahora?', 20, 9, $en);
    envios($c, 'Carlos, te escribo por lo de ayer.', 20, 3, $en);

    $propuesta = collect(Hallazgos::propuestas())->first(fn ($p) => str_contains($p, 'piden una llamada'));
    expect($propuesta)->toBe('Los mensajes que piden una llamada tuvieron 9 de 20 respuestas contra 3 de 20. Prueba una plantilla que pida una llamada.');
});
