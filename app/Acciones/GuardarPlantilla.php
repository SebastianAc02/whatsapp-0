<?php

namespace App\Acciones;

use App\Models\Plantilla;
use App\Models\Regla;
use Illuminate\Support\Facades\DB;

/**
 * Editar una plantilla no la pisa: crea la versión siguiente y apaga la anterior.
 * Así la inteligencia puede comparar versiones.
 */
class GuardarPlantilla
{
    public function crear(string $nombre, string $texto): Plantilla
    {
        return Plantilla::create(['nombre' => $nombre, 'texto' => $texto, 'version' => 1, 'activa' => true]);
    }

    public function editar(Plantilla $anterior, string $nombre, string $texto): Plantilla
    {
        return DB::transaction(function () use ($anterior, $nombre, $texto) {
            $anterior->update(['activa' => false]);
            $nueva = Plantilla::create(['nombre' => $nombre, 'texto' => $texto, 'version' => $anterior->version + 1, 'activa' => true]);
            Regla::where('plantilla_id', $anterior->id)->update(['plantilla_id' => $nueva->id]);

            return $nueva;
        });
    }
}
