<?php

namespace Database\Factories;

use App\Enums\Datentyp;
use App\Models\Zusatzfeld;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Zusatzfeld>
 */
class ZusatzfeldFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $label = fake()->unique()->word();

        return ['name' => strtolower($label), 'label' => ucfirst($label), 'datentyp' => Datentyp::ZEICHENFOLGE, 'laenge' => 0];
    }

    public function datentyp(int $datentyp): static
    {
        return $this->state(fn () => ['datentyp' => $datentyp]);
    }
}
