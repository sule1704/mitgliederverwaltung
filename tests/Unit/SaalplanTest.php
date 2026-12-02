<?php

namespace Tests\Unit;

use App\Models\Sitzplatz;
use App\Support\Saalplan;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class SaalplanTest extends TestCase
{
    /**
     * @return Collection<int, Sitzplatz>
     */
    private function plaetze(int $tische, int $proTisch = 4): Collection
    {
        $plaetze = collect();
        for ($t = 1; $t <= $tische; $t++) {
            for ($p = 1; $p <= $proTisch; $p++) {
                $plaetze->push(new Sitzplatz(['tisch' => $t, 'platz' => ($t - 1) * 20 + $p, 'status' => 'frei']));
            }
        }

        return $plaetze->shuffle();
    }

    public function test_odd_seats_are_left_and_even_seats_right_sorted_front_to_back(): void
    {
        $tisch = Saalplan::aufbauen($this->plaetze(1, 6), null)[0][0][0];

        $this->assertSame(1, $tisch['nummer']);
        $this->assertSame([1, 3, 5], $tisch['links']->pluck('platz')->all());
        $this->assertSame([2, 4, 6], $tisch['rechts']->pluck('platz')->all());
    }

    public function test_the_smallest_seat_number_is_at_the_front_left_of_every_table(): void
    {
        $reihen = Saalplan::aufbauen($this->plaetze(3, 8), null);

        foreach ($reihen[0][0] as $tisch) {
            $kleinste = collect($tisch['links'])->merge($tisch['rechts'])->min('platz');
            $this->assertSame($kleinste, $tisch['links']->first()->platz);
        }
    }

    public function test_tables_are_arranged_by_the_hall_layout(): void
    {
        $reihen = Saalplan::aufbauen($this->plaetze(9), '3,4/2');

        $nummern = fn (array $block) => array_column($block, 'nummer');
        $this->assertSame([1, 2, 3], $nummern($reihen[0][0]));
        $this->assertSame([4, 5, 6, 7], $nummern($reihen[0][1]));
        $this->assertSame([8, 9], $nummern($reihen[1][0]));
        $this->assertCount(2, $reihen);
    }

    public function test_tables_beyond_the_layout_are_appended_in_rows_of_seven(): void
    {
        $reihen = Saalplan::aufbauen($this->plaetze(10), '2');

        $this->assertCount(3, $reihen);
        $this->assertCount(2, $reihen[0][0]);
        $this->assertCount(7, $reihen[1][0]);
        $this->assertCount(1, $reihen[2][0]);
    }

    public function test_without_a_valid_layout_the_hall_standard_is_used(): void
    {
        foreach ([null, '', 'abc', '3;4'] as $aufteilung) {
            $reihen = Saalplan::aufbauen($this->plaetze(20), $aufteilung);

            $this->assertCount(3, $reihen, 'Aufteilung: '.var_export($aufteilung, true));
            $this->assertSame([[1, 2, 3], [4, 5, 6, 7]], array_map(fn ($b) => array_column($b, 'nummer'), $reihen[0]));
            $this->assertSame([[8, 9], [10, 11, 12, 13]], array_map(fn ($b) => array_column($b, 'nummer'), $reihen[1]));
            $this->assertSame([[14, 15, 16], [17, 18, 19, 20]], array_map(fn ($b) => array_column($b, 'nummer'), $reihen[2]));
        }
    }

    public function test_table_14_is_in_the_third_row_by_default(): void
    {
        $reihen = Saalplan::aufbauen($this->plaetze(20), null);

        $dritteReihe = collect($reihen[2])->flatten(1)->pluck('nummer')->all();
        $this->assertContains(14, $dritteReihe);
        $this->assertSame(14, $dritteReihe[0]);
    }

    public function test_block_widths_are_the_maximum_over_all_rows(): void
    {
        $reihen = Saalplan::aufbauen($this->plaetze(20), null);

        $this->assertSame([3, 4], Saalplan::blockBreiten($reihen));
    }

    public function test_layout_longer_than_the_table_count_does_not_create_empty_rows(): void
    {
        $reihen = Saalplan::aufbauen($this->plaetze(2), '3,4/2,4/3,4');

        $this->assertCount(1, $reihen);
        $this->assertCount(1, $reihen[0]);
    }
}
