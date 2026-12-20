<?php

namespace Database\Factories;

use App\Models\Bestellung;
use App\Models\BestellungMitglied;
use App\Models\Mitglied;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BestellungMitglied>
 */
class BestellungMitgliedFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bestellung_id' => Bestellung::factory(),
            'mitglied_id' => Mitglied::factory(),
        ];
    }
}
