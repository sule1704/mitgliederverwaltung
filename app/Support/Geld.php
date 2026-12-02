<?php

namespace App\Support;

class Geld
{
    /**
     * Formatiert einen Betrag deutsch, z. B. 1234.5 => "1.234,50 €".
     */
    public static function format(float|int|string|null $betrag): string
    {
        return number_format((float) $betrag, 2, ',', '.').' €';
    }

    /**
     * Wandelt Eingaben wie "12,50", "12.50" oder "12,50 €" in "12.50" um; Ungültiges bleibt unverändert.
     */
    public static function normalisieren(mixed $eingabe): mixed
    {
        if (! is_string($eingabe)) {
            return $eingabe;
        }

        $bereinigt = trim(str_replace(['€', ' '], '', $eingabe));

        return preg_match('/^\d+([.,]\d{1,2})?$/', $bereinigt) ? str_replace(',', '.', $bereinigt) : $eingabe;
    }
}
