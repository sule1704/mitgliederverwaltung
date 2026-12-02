<?php

namespace App\Enums;

class Beitragsart
{
    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return [
            0 => 'Normal',
            2 => 'Familienangehöriger',
        ];
    }
}
