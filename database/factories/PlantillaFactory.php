<?php

namespace Database\Factories;

use App\Models\Plantilla;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plantilla>
 */
class PlantillaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => 'Paso 3',
            'version' => 1,
            'texto' => '{nombre}, te escribo de nuevo. ¿Te puedo llamar ahora?',
            'activa' => true,
        ];
    }
}
