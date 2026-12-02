<?php

namespace Database\Factories;

use App\Models\Beitragsgruppe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Beitragsgruppe>
 */
class BeitragsgruppeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bezeichnung' => fake()->unique()->words(2, true),
            'betrag' => fake()->randomFloat(2, 0, 100),
            'beitragsart' => 0,
        ];
    }
}
