<?php

use App\Dominio\Metricas;
use App\Enums\Direccion;
use App\Enums\Origen;
use App\Models\Contacto;
use App\Models\EventoRecibido;
use App\Models\Plantilla;
use App\Models\Toque;
use Carbon\CarbonInterface;

function toque(Contacto $c, Direccion $d, CarbonInterface $en, array $extra = []): Toque
{
    return Toque::create(array_merge(['contacto_id' => $c->id, 'direccion' => $d, 'texto' => 'x', 'enviado_en' => $en,
        'origen' => $d === Direccion::Sale ? Origen::Manual : null], $extra));
}

it('una respuesta a las 47 horas cuenta y a las 49 no', function () {
    $e = espacio();
    $p = Plantilla::create(['nombre' => 'x', 'texto' => 'x']);
    $a = contacto($e);
    $b = contacto($e);
    $base = now()->subDays(5);
    toque($a, Direccion::Sale, $base, ['plantilla_id' => $p->id]);
    toque($a, Direccion::Entra, $base->copy()->addHours(47));
    toque($b, Direccion::Sale, $base, ['plantilla_id' => $p->id]);
    toque($b, Direccion::Entra, $base->copy()->addHours(49));

    expect(Metricas::respuestaPorPlantilla())->toBe([['plantilla_id' => $p->id, 'version' => 1, 'envios' => 2, 'respuestas' => 1, 'editados' => 0]]);
});

it('un evento sin regla suma en eventosSinRegla y cuenta por origen', function () {
    $e = espacio();
    $c = contacto($e);
    EventoRecibido::create(['evento' => 'tuvo_reunion', 'fuente' => 'crm', 'resultado' => 'sin_regla']);
    EventoRecibido::create(['evento' => 'tuvo_reunion', 'fuente' => 'crm', 'resultado' => 'sin_regla']);
    toque($c, Direccion::Sale, now(), ['origen' => Origen::Regla]);
    toque($c, Direccion::Sale, now(), ['origen' => Origen::Manual]);

    $r = Metricas::resumen();
    expect($r['eventosSinRegla'])->toBe(['tuvo_reunion' => 2])->and($r['porRegla'])->toBe(1)->and($r['aMano'])->toBe(1);
});
