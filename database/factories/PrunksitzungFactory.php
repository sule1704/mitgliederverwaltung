<?php

namespace Database\Factories;

use App\Models\Prunksitzung;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prunksitzung>
 */
class PrunksitzungFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->numberBetween(1, 999).'. Prunksitzung',
            'datum' => fake()->dateTimeBetween('+1 month', '+1 year')->format('Y-m-d'),
            'einlass' => '18:30:00',
            'beginn' => '19:31:00',
            'preis_normal' => 15,
            'preis_aktiv' => 10,
            'preis_frei' => 0,
        ];
    }
}
