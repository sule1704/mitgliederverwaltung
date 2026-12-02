<?php

namespace Database\Factories;

use App\Models\Prunksitzung;
use App\Models\PrunksitzungLogo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrunksitzungLogo>
 */
class PrunksitzungLogoFactory extends Factory
{
    /**
     * Ein gültiges 1×1-Pixel-PNG.
     */
    public const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==';

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'prunksitzung_id' => Prunksitzung::factory(),
            'dateiname' => 'logo.png',
            'mime' => 'image/png',
            'breite' => 1,
            'hoehe' => 1,
            'groesse' => strlen((string) base64_decode(self::PNG_1X1)),
            'daten' => self::PNG_1X1,
        ];
    }
}
