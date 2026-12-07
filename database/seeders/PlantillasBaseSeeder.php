<?php

namespace Database\Seeders;

use App\Models\Espacio;
use App\Models\Plantilla;
use App\Models\Regla;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Context;

/**
 * Producción: le da a cada espacio sin plantillas las dos de negocio.md y las amarra
 * a sus reglas, que siguen apagadas hasta que el vendedor las active. No crea datos de prueba.
 */
class PlantillasBaseSeeder extends Seeder
{
    public const PLANTILLAS = [
        'dos_llamadas_sin_respuesta' => ['Paso 3', "[Nombre], hablando con varios gerentes de ISPs en [ciudad] me salió el nombre de ustedes.\nTrabajo con varios ISPs a nivel nacional y en [departamento].\n¿Te puedo llamar ahora?"],
        'paso_a_on_hold' => ['Último toque', "[Nombre], vi que de pronto ahora no es prioridad para ustedes.\nDejo a [empresa] en mi radar por si más adelante quieren revisar cómo les están pagando sus usuarios.\n¿Te escribo en unos meses?"],
    ];

    public function run(): void
    {
        foreach (Espacio::all() as $espacio) {
            Context::add('espacio_id', $espacio->id);
            if (Plantilla::count() === 0) {
                foreach (self::PLANTILLAS as $evento => [$nombre, $texto]) {
                    $plantilla = Plantilla::create(['nombre' => $nombre, 'texto' => $texto]);
                    Regla::where('evento', $evento)->update(['plantilla_id' => $plantilla->id]);
                }
            }
        }
        Context::forget('espacio_id');
    }
}
