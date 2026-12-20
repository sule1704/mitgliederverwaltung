<?php

namespace Database\Factories;

use App\Models\Bestellung;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bestellung>
 */
class BestellungFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['user_id' => 1, 'anzahl_tickets' => fake()->numberBetween(1, 10), 'summe' => fake()->randomFloat(2, 0, 200), 'status' => Bestellung::UNBEZAHLT];
    }
}
