<?php

namespace Database\Factories;

use App\Models\Mitglied;
use App\Models\Zusatzfeld;
use App\Models\ZusatzfeldWert;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ZusatzfeldWert>
 */
class ZusatzfeldWertFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['mitglied_id' => Mitglied::factory(), 'zusatzfeld_id' => Zusatzfeld::factory(), 'feld' => fake()->word()];
    }
}
