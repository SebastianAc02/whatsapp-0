<?php

namespace Database\Factories;

use App\Models\Cuenta;
use App\Models\Espacio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cuenta>
 */
class CuentaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'espacio_id' => Espacio::factory(),
            'nombre' => fake()->company(),
            'ciudad' => 'Pasto',
            'departamento' => 'Nariño',
            'estado' => 'activa',
            'ciclo' => 1,
        ];
    }
}
