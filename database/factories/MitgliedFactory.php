<?php

namespace Database\Factories;

use App\Models\Adresstyp;
use App\Models\Mitglied;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mitglied>
 */
class MitgliedFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'adresstyp_id' => Adresstyp::factory(),
            'personenart' => 'n',
            'name' => fake()->lastName(),
            'vorname' => fake()->firstName(),
            'strasse' => fake()->streetAddress(),
            'plz' => fake()->numerify('#####'),
            'ort' => fake()->city(),
            'eintritt' => fake()->date(),
        ];
    }

    public function ausgetreten(): static
    {
        return $this->state(fn () => ['austritt' => now()->subYear()->toDateString()]);
    }
}
