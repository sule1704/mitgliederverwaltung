<?php

namespace Database\Factories;

use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sitzplatz>
 */
class SitzplatzFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'prunksitzung_id' => Prunksitzung::factory(),
            'tisch' => fake()->numberBetween(1, 20),
            'platz' => fake()->unique()->numberBetween(1, 5000),
            'zusatz' => '',
            'status' => 'frei',
            'kategorie' => 'normal',
        ];
    }
}
