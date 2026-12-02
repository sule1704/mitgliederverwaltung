<?php

namespace App\Enums;

class Geschlecht
{
    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            'm' => 'Männlich',
            'w' => 'Weiblich',
            'o' => 'Ohne Angabe',
        ];
    }
}
