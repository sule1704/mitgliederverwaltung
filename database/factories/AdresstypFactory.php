<?php

namespace Database\Factories;

use App\Models\Adresstyp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Adresstyp>
 */
class AdresstypFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bezeichnung' => fake()->unique()->word(),
            'bezeichnung_plural' => fake()->unique()->word(),
        ];
    }
}
