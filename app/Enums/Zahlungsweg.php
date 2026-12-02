<?php

namespace App\Enums;

class Zahlungsweg
{
    public const STANDARD = 0;

    public const BASISLASTSCHRIFT = 1;

    public const UEBERWEISUNG = 2;

    public const BARZAHLUNG = 3;

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return [
            self::BASISLASTSCHRIFT => 'Basislastschrift',
            self::UEBERWEISUNG => 'Überweisung',
            self::BARZAHLUNG => 'Barzahlung',
        ];
    }

    public static function label(?int $key): string
    {
        return $key === self::STANDARD ? 'Standard' : (self::options()[$key] ?? '');
    }
}
