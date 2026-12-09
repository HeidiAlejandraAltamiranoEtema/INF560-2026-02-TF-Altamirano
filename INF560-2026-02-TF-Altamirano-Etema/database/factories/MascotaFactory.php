<?php

namespace Database\Factories;

use App\Models\Mascota;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mascota>
 */
class MascotaFactory extends Factory
{
    protected $model = Mascota::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nombre' => fake()->firstName(),
            'especie' => fake()->randomElement(['perro', 'gato', 'conejo']),
            'raza' => 'Mestizo',
            'edad_meses' => fake()->numberBetween(2, 120),
            'peso_kg' => fake()->randomFloat(2, 1.5, 35.0),
            'estado' => fake()->randomElement(['activo', 'en_tratamiento', 'alta']),
            'foto_url' => null,
        ];
    }
}