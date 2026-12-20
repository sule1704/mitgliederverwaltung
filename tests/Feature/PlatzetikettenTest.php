<?php

namespace Tests\Feature;

use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatzetikettenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, array<int, int|string>>  $plaetze  [tisch, platz, zusatz, status]
     */
    private function plan(array $plaetze, ?Prunksitzung $p = null): Prunksitzung
    {
        $p ??= Prunksitzung::factory()->create(['name' => '1. Prunksitzung']);
        foreach ($plaetze as $platz) {
            Sitzplatz::factory()->create([
                'prunksitzung_id' => $p->id, 'tisch' => $platz[0], 'platz' => $platz[1], 'zusatz' => $platz[2] ?? '', 'status' => $platz[3] ?? 'frei',
            ]);
        }

        return $p;
    }

    /**
     * @return array<int, array{int, int}>
     */
    private function tischMit(int $anzahl, int $tisch = 1): array
    {
        return array_map(fn ($i) => [$tisch, $i], range(1, $anzahl));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $p = $this->plan($this->tischMit(2));

        $this->get(route('prunksitzungen.etiketten', $p))->assertRedirect(route('login'));
    }

    public function test_the_list_links_the_labels_between_change_and_delete(): void
    {
        $p = $this->plan($this->tischMit(2));

        $html = $this->actingAs(User::factory()->create())->get(route('prunksitzungen.index'))->assertOk()->getContent();

        $aendern = strpos($html, 'Ändern</a>');
        $etiketten = strpos($html, 'Platzetiketten drucken');
        $loeschen = strpos($html, 'Löschen</button>');
        $this->assertNotFalse($etiketten);
        $this->assertTrue($aendern < $etiketten && $etiketten < $loeschen, 'Reihenfolge: Ändern, Platzetiketten drucken, Löschen');
        $this->assertStringContainsString('href="'.route('prunksitzungen.etiketten', $p).'" target="_blank"', $html);
    }

    public function test_sessions_without_a_seating_plan_have_no_label_link(): void
    {
        Prunksitzung::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.index'))->assertDontSee('Platzetiketten drucken');
    }

    public function test_the_page_prints_a_label_per_seat_with_table_and_seat_number(): void
    {
        $p = $this->plan([[3, 41], [3, 42], [12, 237]]);

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', $p))
            ->assertOk()
            ->assertSee('3 Etiketten')
            ->assertSee('Tisch 3')
            ->assertSee('Platz 41')
            ->assertSee('Tisch 12')
            ->assertSee('Platz 237')
            ->assertSee('1. Prunksitzung');
    }

    public function test_labels_are_in_table_order_left_side_first(): void
    {
        $p = $this->plan([[1, 4], [1, 1], [1, 2], [1, 3]]);

        $html = $this->actingAs(User::factory()->create())->get(route('prunksitzungen.etiketten', $p))->getContent();

        preg_match_all('/Platz (\d+A?)</', $html, $treffer);
        $this->assertSame(['1', '3', '2', '4'], $treffer[1]);
    }

    public function test_sold_extra_seats_are_printed_and_others_are_not(): void
    {
        $p = $this->plan([
            [1, 1], [1, 2], [1, 3], [1, 4],
            [1, 1, 'vorne', 'verkauft'], [1, 3, 'hinten', 'aus'], [1, 2, 'vorne', 'frei'], [1, 4, 'hinten', 'verkauft'],
        ]);

        $html = $this->actingAs(User::factory()->create())->get(route('prunksitzungen.etiketten', $p))
            ->assertSee('6 Etiketten')
            ->assertSee('davon 2 verkaufte Zusatzplätze')
            ->getContent();

        preg_match_all('/Platz (\d+A?)</', $html, $treffer);
        $this->assertSame(['1A', '1', '3', '2', '4', '4A'], $treffer[1]);
    }

    public function test_the_sheet_matches_the_zweckform_l4736rev_layout(): void
    {
        $p = $this->plan($this->tischMit(60));

        $html = $this->actingAs(User::factory()->create())->get(route('prunksitzungen.etiketten', $p))
            ->assertSee('60 Etiketten')
            ->assertSee('auf 2 Bögen')
            ->assertSee('4 × 12 Etiketten je Bogen')
            ->assertSee('Zweckform L4736REV')
            ->assertSee('size: A4 portrait', false)
            ->assertSee('grid-template-columns: repeat(4, 45.72mm)', false)
            ->assertSee('grid-auto-rows: 21.17mm', false)
            ->assertSee('column-gap: 2.54mm', false)
            ->assertSee('row-gap: 0mm', false)
            ->assertSee('padding: 21.41mm 0 0 9.75mm', false)
            ->getContent();

        $this->assertSame(2, substr_count($html, '<div class="blatt">'));
        $this->assertSame(60, substr_count($html, '<div class="etikett '));
    }

    public function test_the_form_shows_the_default_values(): void
    {
        $p = $this->plan($this->tischMit(2));

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', $p))
            ->assertSee('name="breite" value="45.72"', false)
            ->assertSee('name="hoehe" value="21.17"', false)
            ->assertSee('name="abstand_horizontal" value="2.54"', false)
            ->assertSee('name="abstand_vertikal" value="0"', false)
            ->assertSee('name="rand_links" value="9.75"', false)
            ->assertSee('name="rand_oben" value="21.41"', false);
    }

    public function test_exactly_one_full_sheet_fits_48_labels(): void
    {
        $p = $this->plan($this->tischMit(48));
        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.etiketten', $p))->assertSee('auf 1 Bogen');

        $q = $this->plan($this->tischMit(49), Prunksitzung::factory()->create());
        $this->get(route('prunksitzungen.etiketten', $q))->assertSee('auf 2 Bögen');
    }

    public function test_label_size_gaps_and_margins_can_be_adjusted(): void
    {
        $p = $this->plan($this->tischMit(2));

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', [
                'prunksitzung' => $p, 'breite' => 48.5, 'hoehe' => 20, 'abstand_horizontal' => 1, 'abstand_vertikal' => 1,
                'rand_links' => 8, 'rand_oben' => 3,
            ]))
            ->assertOk()
            ->assertSee('repeat(4, 48.5mm)', false)
            ->assertSee('grid-auto-rows: 20mm', false)
            ->assertSee('column-gap: 1mm', false)
            ->assertSee('row-gap: 1mm', false)
            ->assertSee('padding: 3mm 0 0 8mm', false);
    }

    public function test_too_tall_labels_reduce_the_rows_and_show_a_warning(): void
    {
        $p = $this->plan($this->tischMit(60));

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', ['prunksitzung' => $p, 'hoehe' => 25]))
            ->assertOk()
            ->assertSee('passen nur 11 statt 12 Reihen')
            ->assertSee('höchstens 22,97 mm')
            ->assertSee('4 × 11 Etiketten je Bogen')
            ->assertSee('auf 2 Bögen');
    }

    public function test_the_default_layout_needs_no_warning(): void
    {
        $p = $this->plan($this->tischMit(2));

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', $p))
            ->assertDontSee('passen nur')
            ->assertDontSee('breiter als ein A4-Blatt');
    }

    public function test_columns_that_are_too_wide_show_a_warning(): void
    {
        $p = $this->plan($this->tischMit(2));

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', ['prunksitzung' => $p, 'breite' => 60]))
            ->assertSee('breiter als ein A4-Blatt');
    }

    public function test_used_labels_of_a_started_sheet_can_be_skipped(): void
    {
        $p = $this->plan($this->tischMit(3));

        $html = $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', ['prunksitzung' => $p, 'ueberspringen' => 5]))
            ->assertOk()
            ->getContent();

        $this->assertSame(5, substr_count($html, 'class="etikett leer"'));
        $this->assertSame(3, substr_count($html, '<div class="platz">'));
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $p = $this->plan($this->tischMit(2));
        $user = User::factory()->create();

        foreach ([['hoehe' => 0], ['hoehe' => 'abc'], ['breite' => 500], ['ueberspringen' => 48], ['ueberspringen' => -1], ['rand_links' => -5], ['abstand_horizontal' => -1], ['abstand_vertikal' => 99]] as $parameter) {
            $this->actingAs($user)
                ->from(route('prunksitzungen.index'))
                ->get(route('prunksitzungen.etiketten', ['prunksitzung' => $p] + $parameter))
                ->assertSessionHasErrors();
        }
    }

    public function test_a_session_without_seats_shows_a_hint_instead_of_sheets(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', $p))
            ->assertOk()
            ->assertSee('0 Etiketten')
            ->assertSee('Keine Plätze vorhanden')
            ->assertDontSee('<div class="blatt">', false);
    }

    public function test_only_the_seats_of_the_chosen_session_are_printed(): void
    {
        $p = $this->plan([[1, 1]]);
        $this->plan([[9, 99]], Prunksitzung::factory()->create(['name' => 'Fremd']));

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', $p))
            ->assertSee('1 Etiketten')
            ->assertDontSee('Platz 99');
    }

    public function test_the_page_has_a_print_button_and_is_hidden_when_printing(): void
    {
        $p = $this->plan($this->tischMit(2));

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', $p))
            ->assertSee('window.print()', false)
            ->assertSee('@media print', false)
            ->assertSee('.werkzeug { display: none; }', false);
    }
}
