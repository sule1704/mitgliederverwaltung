<?php

namespace Tests\Unit;

use App\Models\Sitzplatz;
use App\Support\Platzetiketten;
use App\Support\Tischetiketten;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class TischetikettenListeTest extends TestCase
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

    public function test_each_table_gets_two_labels_in_ascending_order(): void
    {
        $etiketten = Tischetiketten::fuer($this->plaetze([
            [12, 237], [12, 238], [2, 21], [2, 22], [10, 189], [10, 190], [2, 23],
        ]));

        $this->assertSame([2, 2, 10, 10, 12, 12], array_column($etiketten, 'tisch'));
    }

    public function test_the_number_of_labels_per_table_is_two(): void
    {
        $this->assertSame(2, Tischetiketten::ETIKETTEN_JE_TISCH);
        $this->assertCount(40, Tischetiketten::fuer($this->plaetze(array_map(fn ($t) => [$t, $t * 10], range(1, 20)))));
    }

    public function test_extra_seats_and_statuses_do_not_change_the_tables(): void
    {
        $etiketten = Tischetiketten::fuer($this->plaetze([
            [1, 1, '', 'frei'], [1, 1, 'vorne', 'verkauft'], [1, 2, '', 'gesperrt'], [1, 2, 'hinten', 'aus'],
        ]));

        $this->assertSame([1, 1], array_column($etiketten, 'tisch'));
    }

    public function test_no_seats_give_no_labels(): void
    {
        $this->assertSame([], Tischetiketten::fuer(collect()));
    }

    public function test_the_default_sheet_is_the_zweckform_l4737rev(): void
    {
        $this->assertSame(27, Tischetiketten::SPALTEN * Tischetiketten::REIHEN);
        $this->assertEqualsWithDelta(63.5, Tischetiketten::ETIKETT_BREITE, 0.05);
        $this->assertEqualsWithDelta(29.6, Tischetiketten::ETIKETT_HOEHE, 0.05);
        $this->assertTrue(Platzetiketten::passtInDieBreite(
            Tischetiketten::ETIKETT_BREITE, Tischetiketten::SPALTENABSTAND, Tischetiketten::RAND_LINKS, Tischetiketten::SPALTEN,
        ));
        $this->assertSame(9, Platzetiketten::passendeReihen(
            Tischetiketten::ETIKETT_HOEHE, Tischetiketten::ZEILENABSTAND, Tischetiketten::RAND_OBEN, Tischetiketten::REIHEN,
        ));
    }

    public function test_the_sheets_hold_27_labels_each(): void
    {
        $etiketten = Tischetiketten::fuer($this->plaetze(array_map(fn ($t) => [$t, $t], range(1, 20))));

        $boegen = Platzetiketten::boegen($etiketten, Tischetiketten::SPALTEN * Tischetiketten::REIHEN);

        $this->assertSame([27, 13], array_map('count', $boegen));
    }

    public function test_the_presets_describe_both_sheets(): void
    {
        $platz = Platzetiketten::bogen();
        $tisch = Tischetiketten::bogen();

        $this->assertSame([4, 12], [$platz['spalten'], $platz['reihen']]);
        $this->assertSame([3, 9], [$tisch['spalten'], $tisch['reihen']]);
        $this->assertStringContainsString('L4736REV', $platz['bezeichnung']);
        $this->assertStringContainsString('L4737REV', $tisch['bezeichnung']);
    }

    public function test_columns_and_rows_of_the_table_sheet_fit_on_a4(): void
    {
        $this->assertLessThanOrEqual(
            Platzetiketten::SEITE_BREITE,
            Tischetiketten::RAND_LINKS + 3 * Tischetiketten::ETIKETT_BREITE + 2 * Tischetiketten::SPALTENABSTAND,
        );
        $this->assertLessThanOrEqual(
            Platzetiketten::SEITE_HOEHE,
            Tischetiketten::RAND_OBEN + 9 * Tischetiketten::ETIKETT_HOEHE,
        );
    }
}
