<?php

namespace App\Enums;

class Datentyp
{
    public const ZEICHENFOLGE = 1;

    public const DATUM = 2;

    public const GANZZAHL = 3;

    public const WAEHRUNG = 5;

    public const JANEIN = 6;

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return [
            self::ZEICHENFOLGE => 'Zeichenfolge',
            self::DATUM => 'Datum',
            self::GANZZAHL => 'Ganzzahl',
            self::WAEHRUNG => 'Währung',
            self::JANEIN => 'Ja/Nein',
        ];
    }

    /**
     * Spalte in zusatzfeld_werte, in der Werte dieses Datentyps liegen.
     */
    public static function column(int $datentyp): string
    {
        return match ($datentyp) {
            self::DATUM => 'felddatum',
            self::GANZZAHL => 'feldganzzahl',
            self::WAEHRUNG => 'feldwaehrung',
            self::JANEIN => 'feldjanein',
            default => 'feld',
        };
    }
}
