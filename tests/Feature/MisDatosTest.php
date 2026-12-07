<?php

use App\Acciones\MisDatos;
use App\Enums\Direccion;
use App\Models\Bitacora;
use App\Models\Espacio;
use App\Models\Plantilla;
use App\Models\Toque;

it('el zip trae un CSV por tabla y no trae datos de otro espacio', function () {
    $otro = Espacio::factory()->create();
    contacto($otro, ['nombre' => 'Empresa Ajena']);
    $e = espacio();
    $c = contacto($e, ['nombre' => 'Red Andina']);
    Toque::create(['contacto_id' => $c->id, 'direccion' => Direccion::Entra, 'texto' => 'hola', 'enviado_en' => now()]);

    $respuesta = entrarA($e)->get('/mis-datos/exportar')->assertOk();
    $zip = new ZipArchive;
    $zip->open($respuesta->baseResponse->getFile()->getPathname());

    $nombres = collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i))->sort()->values()->all();
    expect($nombres)->toBe(['bitacora.csv', 'campana_contactos.csv', 'campanas.csv', 'contactos.csv', 'cuentas.csv', 'eventos_recibidos.csv', 'plantillas.csv', 'programados.csv', 'reglas.csv', 'toques.csv'])
        ->and($zip->getFromName('cuentas.csv'))->toContain('Red Andina')->not->toContain('Empresa Ajena')
        ->and($zip->getFromName('toques.csv'))->toContain('hola');
});

it('después del borrado no queda ninguna fila del espacio y el gateway recibió el cierre', function () {
    $e = espacio();
    $c = contacto($e);
    Plantilla::create(['nombre' => 'x', 'texto' => 'y']);
    Toque::create(['contacto_id' => $c->id, 'direccion' => Direccion::Entra, 'texto' => 'hola', 'enviado_en' => now()]);
    Bitacora::anotar('algo');

    entrarA($e)->delete('/mis-datos', ['numero' => 'otro'])->assertSessionHasErrors('numero');
    entrarA($e)->delete('/mis-datos', ['numero' => $e->numero])->assertRedirect('/conectar');

    foreach (MisDatos::TABLAS as $tabla) {
        expect(DB::table($tabla)->where('espacio_id', $e->id)->count())->toBe(0);
    }
    expect(Espacio::find($e->id))->toBeNull()->and(gateway()->cerrados)->toBe([$e->instancia]);
});

it('la página muestra el token de la API', function () {
    $e = espacio();
    entrarA($e)->get('/mis-datos')->assertInertia(fn ($p) => $p->component('mis-datos')->where('token', $e->api_token));
});
