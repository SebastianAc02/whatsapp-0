<?php

namespace Database\Seeders;

use App\Dominio\PlantillasBase;
use App\Models\Espacio;
use Illuminate\Database\Seeder;

/**
 * Producción: le pone a cada espacio las plantillas base que le falten. No crea datos de prueba.
 */
class PlantillasBaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Espacio::all() as $espacio) {
            PlantillasBase::completar($espacio->id);
        }
    }
}
