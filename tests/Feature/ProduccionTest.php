<?php

use App\Http\Controllers\EntradaLocalController;
use App\Models\Espacio;
use App\Models\Plantilla;
use App\Models\Regla;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PlantillasBaseSeeder;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Vuelve a cargar routes/web.php con el entorno dado y devuelve las URIs registradas.
 */
function rutasEn(string $entorno): array
{
    app()['env'] = $entorno;
    Route::setRoutes(new RouteCollection);
    Route::middleware('web')->group(base_path('routes/web.php'));

    return collect(Route::getRoutes()->getRoutes())->map->uri()->all();
}

it('en local /entrar-local sí se registra (control de la prueba de producción)', function () {
    expect(rutasEn('local'))->toContain('entrar-local');
});

it('en producción /entrar-local no se registra y responde 404 aunque exista el espacio de prueba', function () {
    app()['env'] = 'local';
    (new DatabaseSeeder)->run();

    expect(rutasEn('production'))->not->toContain('entrar-local')->toContain('conectar');
    $this->get('/entrar-local')->assertNotFound();
    $this->get('/contactos')->assertRedirect('/conectar');
});

it('en producción el controlador de entrada local responde 404 aunque lo llamen directo', function () {
    app()['env'] = 'production';

    (new EntradaLocalController)(Request::create('/entrar-local'));
})->throws(NotFoundHttpException::class);

it('en producción DatabaseSeeder no siembra los datos de prueba', function () {
    app()['env'] = 'production';

    (new DatabaseSeeder)->run();

    expect(Espacio::count())->toBe(0);
});

it('un número nuevo nace con las cuatro plantillas base, amarradas a sus reglas apagadas, una sola vez', function () {
    $e = Espacio::nuevo('573101234567');

    (new PlantillasBaseSeeder)->run();
    (new PlantillasBaseSeeder)->run();

    Context::add('espacio_id', $e->id);
    expect(Plantilla::orderBy('id')->pluck('nombre')->all())->toBe(['Después de dos llamadas', 'Paso a on hold', 'PBX texto 1', 'PBX texto 2'])
        ->and(Regla::whereNull('plantilla_id')->count())->toBe(0)
        ->and(Regla::where('activa', true)->count())->toBe(0)
        ->and(Espacio::count())->toBe(1);
});
