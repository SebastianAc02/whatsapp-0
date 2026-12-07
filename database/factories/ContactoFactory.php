<?php

namespace Database\Factories;

use App\Models\Contacto;
use App\Models\Cuenta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contacto>
 */
class ContactoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cuenta_id' => Cuenta::factory(),
            'espacio_id' => fn (array $a) => Cuenta::withoutGlobalScopes()->find($a['cuenta_id'])?->espacio_id,
            'nombre' => fake()->firstName(),
            'telefono' => '57315'.fake()->unique()->numerify('#######'),
        ];
    }
}
