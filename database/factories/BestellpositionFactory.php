<?php

namespace Database\Factories;

use App\Models\Bestellposition;
use App\Models\Bestellung;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bestellposition>
 */
class BestellpositionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bestellung_id' => Bestellung::factory(),
            'veranstaltung' => '1. Prunksitzung',
            'anzahl' => 2,
            'summe' => 30,
            'plaetze' => 'Tisch 1, Platz 1; Tisch 1, Platz 2',
        ];
    }
}
