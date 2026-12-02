<?php

namespace App\Enums;

class Zahlungsrhythmus
{
    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return [
            12 => 'Jährlich',
            6 => 'Halbjährlich',
            3 => 'Vierteljährlich',
            1 => 'Monatlich',
        ];
    }
}
