<?php

namespace Database\Factories;

use App\Models\Espacio;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Espacio>
 */
class EspacioFactory extends Factory
{
    public function definition(): array
    {
        $numero = '57310'.fake()->unique()->numerify('#######');

        return [
            'numero' => $numero,
            'instancia' => 'w0-'.$numero,
            'webhook_secret' => Str::random(40),
            'api_token' => Str::random(48),
            'zona_horaria' => 'America/Bogota',
            'conectado' => true,
        ];
    }
}
