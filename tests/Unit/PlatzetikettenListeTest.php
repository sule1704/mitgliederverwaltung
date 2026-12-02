<?php

namespace Tests\Unit;

use App\Models\Sitzplatz;
use App\Support\Platzetiketten;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PlatzetikettenListeTest extends TestCase
{
    /**
     * @param  array<int, array<int, int|string>>  $plaetze  [tisch, platz, zusatz, status]
     * @return Collection<int, Sitzplatz>
     */
    private function plaetze(array $plaetze): Collection
    {
        return collect($plaetze)->map(fn (array $p) => new Sitzplatz([
            'tisch' => $p[0], 'platz' => $p[1], 'zusatz' => $p[2] ?? '', 'status' => $p[3] ?? 'frei',
        ]))->shuffle();
    }

    /**
     * @param  array<int, array{tisch: int, platz: string, zusatz: bool}>  $etiketten
     * @return array<int, string>
     */
    private function texte(array $etiketten): array
    {
        return array_map(fn ($e) => $e['tisch'].':'.$e['platz'], $etiketten);
    }

    public function test_per_table_the_left_side_comes_before_the_right_side(): void
    {
        $etiketten = Platzetiketten::fuer($this->plaetze([
            [1, 1], [1, 2], [1, 3], [1, 4], [1, 5], [1, 6],
        ]));

        $this->assertSame(['1:1', '1:3', '1:5', '1:2', '1:4', '1:6'], $this->texte($etiketten));
    }

    public function test_tables_are_in_ascending_order(): void
    {
        $etiketten = Platzetiketten::fuer($this->plaetze([
            [12, 237], [12, 238], [2, 21], [2, 22], [10, 189], [10, 190],
        ]));

        $this->assertSame(['2:21', '2:22', '10:189', '10:190', '12:237', '12:238'], $this->texte($etiketten));
    }

    public function test_sold_extra_seats_are_printed_at_the_start_and_end_of_their_side(): void
    {
        $etiketten = Platzetiketten::fuer($this->plaetze([
            [1, 1], [1, 2], [1, 3], [1, 4],
            [1, 1, 'vorne', 'verkauft'], [1, 3, 'hinten', 'verkauft'],
            [1, 2, 'vorne', 'verkauft'], [1, 4, 'hinten', 'verkauft'],
        ]));

        $this->assertSame(['1:1A', '1:1', '1:3', '1:3A', '1:2A', '1:2', '1:4', '1:4A'], $this->texte($etiketten));
        $this->assertSame([true, false, false, true, true, false, false, true], array_column($etiketten, 'zusatz'));
    }

    public function test_only_sold_extra_seats_are_printed(): void
    {
        $etiketten = Platzetiketten::fuer($this->plaetze([
            [1, 1], [1, 2],
            [1, 1, 'vorne', 'aus'], [1, 1, 'hinten', 'frei'], [1, 2, 'vorne', 'reserviert'], [1, 2, 'hinten', 'verkauft'],
        ]));

        $this->assertSame(['1:1', '1:2', '1:2A'], $this->texte($etiketten));
    }

    public function test_regular_seats_are_printed_whatever_their_status(): void
    {
        $etiketten = Platzetiketten::fuer($this->plaetze([
            [1, 1, '', 'frei'], [1, 3, '', 'reserviert'], [1, 5, '', 'verkauft'], [1, 7, '', 'gesperrt'],
        ]));

        $this->assertSame(['1:1', '1:3', '1:5', '1:7'], $this->texte($etiketten));
    }

    public function test_no_seats_give_no_labels(): void
    {
        $this->assertSame([], Platzetiketten::fuer(collect()));
    }

    public function test_labels_are_split_into_sheets(): void
    {
        $etiketten = array_map(fn ($i) => ['tisch' => 1, 'platz' => (string) $i, 'zusatz' => false], range(1, 120));

        $boegen = Platzetiketten::boegen($etiketten, 56);

        $this->assertCount(3, $boegen);
        $this->assertSame([56, 56, 8], array_map('count', $boegen));
        $this->assertSame('57', $boegen[1][0]['platz']);
    }

    public function test_skipping_leaves_empty_positions_at_the_start(): void
    {
        $etiketten = array_map(fn ($i) => ['tisch' => 1, 'platz' => (string) $i, 'zusatz' => false], range(1, 60));

        $boegen = Platzetiketten::boegen($etiketten, 56, 10);

        $this->assertCount(2, $boegen);
        $this->assertSame(array_fill(0, 10, null), array_slice($boegen[0], 0, 10));
        $this->assertSame('1', $boegen[0][10]['platz']);
        $this->assertSame(14, count($boegen[1]));
    }

    public function test_no_labels_give_no_sheets(): void
    {
        $this->assertSame([], Platzetiketten::boegen([], 56));
    }

    /**
     * @return array<string, array{0: float, 1: float, 2: int}>
     */
    public static function reihen(): array
    {
        return [
            'passt genau' => [21.2, 0.0, 14],
            'obere Grenze' => [21.21, 0.0, 14],
            'zu hoch für 14' => [21.6, 0.0, 13],
            'niedriger' => [20.0, 0.0, 14],
            'mit Rand' => [21.2, 5.0, 13],
            'sehr hoch' => [100.0, 0.0, 2],
            'ungültig' => [0.0, 0.0, 0],
        ];
    }

    #[DataProvider('reihen')]
    public function test_rows_that_fit_on_an_a4_sheet(float $hoehe, float $randOben, int $erwartet): void
    {
        $this->assertSame($erwartet, Platzetiketten::passendeReihen($hoehe, $randOben));
    }

    public function test_the_default_sheet_fits_on_a4(): void
    {
        $this->assertLessThanOrEqual(Platzetiketten::SEITE_HOEHE, Platzetiketten::REIHEN * Platzetiketten::ETIKETT_HOEHE);
        $this->assertLessThanOrEqual(Platzetiketten::SEITE_BREITE, Platzetiketten::SPALTEN * Platzetiketten::ETIKETT_BREITE);
        // 14 Reihen à 21,6 mm wären 302,4 mm und damit höher als A4 (297 mm)
        $this->assertGreaterThan(Platzetiketten::SEITE_HOEHE, Platzetiketten::REIHEN * 21.6);
    }
}
