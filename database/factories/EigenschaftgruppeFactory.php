<?php

namespace Database\Factories;

use App\Models\Eigenschaftgruppe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Eigenschaftgruppe>
 */
class EigenschaftgruppeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['bezeichnung' => fake()->unique()->word(), 'pflicht' => false, 'max1' => false];
    }
}
