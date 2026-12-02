<?php

namespace Database\Factories;

use App\Models\Eigenschaft;
use App\Models\Eigenschaftgruppe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Eigenschaft>
 */
class EigenschaftFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['eigenschaftgruppe_id' => Eigenschaftgruppe::factory(), 'bezeichnung' => fake()->unique()->word()];
    }
}
