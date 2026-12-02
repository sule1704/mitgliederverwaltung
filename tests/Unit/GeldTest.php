<?php

namespace Tests\Unit;

use App\Support\Geld;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GeldTest extends TestCase
{
    public function test_amounts_are_formatted_in_german_style(): void
    {
        $this->assertSame('0,00 €', Geld::format(0));
        $this->assertSame('12,50 €', Geld::format('12.50'));
        $this->assertSame('1.234,50 €', Geld::format(1234.5));
        $this->assertSame('0,00 €', Geld::format(null));
    }

    /**
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    public static function eingaben(): array
    {
        return [
            'komma' => ['12,50', '12.50'],
            'punkt' => ['12.50', '12.50'],
            'ganzzahl' => ['12', '12'],
            'mit euro' => ['12,5 €', '12.5'],
            'mit leerzeichen' => [' 8 ', '8'],
            'kein betrag' => ['gratis', 'gratis'],
            'tausender' => ['1.234,50', '1.234,50'],
            'drei nachkommastellen' => ['1,234', '1,234'],
            'negativ' => ['-1', '-1'],
            'leer' => ['', ''],
            'kein text' => [null, null],
        ];
    }

    #[DataProvider('eingaben')]
    public function test_inputs_are_normalised_or_left_alone(mixed $eingabe, mixed $erwartet): void
    {
        $this->assertSame($erwartet, Geld::normalisieren($eingabe));
    }
}
