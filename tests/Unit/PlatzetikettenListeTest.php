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
        $etiketten = array_map(fn ($i) => ['tisch' => 1, 'platz' => (string) $i, 'zusatz' => false], range(1, 100));

        $boegen = Platzetiketten::boegen($etiketten, 48);

        $this->assertCount(3, $boegen);
        $this->assertSame([48, 48, 4], array_map('count', $boegen));
        $this->assertSame('49', $boegen[1][0]['platz']);
    }

    public function test_skipping_leaves_empty_positions_at_the_start(): void
    {
        $etiketten = array_map(fn ($i) => ['tisch' => 1, 'platz' => (string) $i, 'zusatz' => false], range(1, 60));

        $boegen = Platzetiketten::boegen($etiketten, 48, 10);

        $this->assertCount(2, $boegen);
        $this->assertSame(array_fill(0, 10, null), array_slice($boegen[0], 0, 10));
        $this->assertSame('1', $boegen[0][10]['platz']);
        $this->assertSame(22, count($boegen[1]));
    }

    public function test_no_labels_give_no_sheets(): void
    {
        $this->assertSame([], Platzetiketten::boegen([], 48));
    }

    /**
     * @return array<string, array{0: float, 1: float, 2: float, 3: int}>
     */
    public static function reihen(): array
    {
        return [
            'Zweckform L4736REV' => [21.17, 0.0, 21.41, 12],
            'ohne oberen Rand wären es mehr, aber höchstens 12' => [21.2, 0.0, 0.0, 12],
            'höhere Etiketten' => [25.0, 0.0, 21.41, 11],
            'mit Zeilenabstand' => [21.17, 2.0, 21.41, 11],
            'großer Rand oben' => [21.2, 0.0, 60.0, 11],
            'sehr hoch' => [100.0, 0.0, 0.0, 2],
            'ungültig' => [0.0, 0.0, 0.0, 0],
        ];
    }

    #[DataProvider('reihen')]
    public function test_rows_that_fit_on_an_a4_sheet(float $hoehe, float $zeilenabstand, float $randOben, int $erwartet): void
    {
        $this->assertSame($erwartet, Platzetiketten::passendeReihen($hoehe, $zeilenabstand, $randOben));
    }

    public function test_columns_must_fit_into_the_a4_width(): void
    {
        $this->assertTrue(Platzetiketten::passtInDieBreite(45.72, 2.54, 9.75));
        $this->assertFalse(Platzetiketten::passtInDieBreite(50.0, 2.54, 9.75));
        $this->assertFalse(Platzetiketten::passtInDieBreite(45.72, 2.54, 30.0));
    }

    public function test_the_default_sheet_is_the_zweckform_l4736rev(): void
    {
        $this->assertSame(48, Platzetiketten::SPALTEN * Platzetiketten::REIHEN);
        $this->assertSame(12, Platzetiketten::passendeReihen(Platzetiketten::ETIKETT_HOEHE, Platzetiketten::ZEILENABSTAND, Platzetiketten::RAND_OBEN));
        $this->assertTrue(Platzetiketten::passtInDieBreite(Platzetiketten::ETIKETT_BREITE, Platzetiketten::SPALTENABSTAND, Platzetiketten::RAND_LINKS));
        // Etikett 45,7 × 21,2 mm
        $this->assertEqualsWithDelta(45.7, Platzetiketten::ETIKETT_BREITE, 0.05);
        $this->assertEqualsWithDelta(21.2, Platzetiketten::ETIKETT_HOEHE, 0.05);
        // alle zwölf Reihen liegen auf dem Blatt
        $this->assertLessThanOrEqual(
            Platzetiketten::SEITE_HOEHE,
            Platzetiketten::RAND_OBEN + Platzetiketten::REIHEN * Platzetiketten::ETIKETT_HOEHE,
        );
    }
}
