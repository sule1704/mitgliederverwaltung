<?php

namespace App\Enums;

class Zahlungstermin
{
    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return [
            1 => 'Monatlich',
            31 => 'Vierteljährlich (Jan./Apr./Juli/Okt)',
            32 => 'Vierteljährlich (Feb./Mai /Aug./Nov.)',
            33 => 'Vierteljährlich (März/Juni/Sep./Dez.)',
            61 => 'Halbjährlich (Jan./Juli)',
            62 => 'Halbjährlich (Feb./Aug.)',
            63 => 'Halbjährlich (März/Sep.)',
            64 => 'Halbjährlich (Apr./Okt.)',
            65 => 'Halbjährlich (Mai /Nov.)',
            66 => 'Halbjährlich (Juni/Dez.)',
            1201 => 'Jährlich (Jan.)',
            1202 => 'Jährlich (Feb.)',
            1203 => 'Jährlich (März)',
            1204 => 'Jährlich (Apr.)',
            1205 => 'Jährlich (Mai )',
            1206 => 'Jährlich (Juni)',
            1207 => 'Jährlich (Juli)',
            1208 => 'Jährlich (Aug.)',
            1209 => 'Jährlich (Sep.)',
            1210 => 'Jährlich (Okt.)',
            1211 => 'Jährlich (Nov.)',
            1212 => 'Jährlich (Dez.)',
        ];
    }
}
