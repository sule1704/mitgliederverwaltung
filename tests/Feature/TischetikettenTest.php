<?php

namespace Tests\Feature;

use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TischetikettenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Legt Plätze an: für jeden Tisch zwei Plätze (ungerade links, gerade rechts).
     *
     * @param  array<int, int>  $tische
     */
    private function plan(array $tische, ?Prunksitzung $p = null): Prunksitzung
    {
        $p ??= Prunksitzung::factory()->create(['name' => '1. Prunksitzung']);
        foreach ($tische as $tisch) {
            foreach ([$tisch * 20 + 1, $tisch * 20 + 2] as $platz) {
                Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => $tisch, 'platz' => $platz]);
            }
        }

        return $p;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $p = $this->plan([1]);

        $this->get(route('prunksitzungen.tischetiketten', $p))->assertRedirect(route('login'));
    }

    public function test_the_list_links_the_table_labels_after_the_seat_labels(): void
    {
        $p = $this->plan([1]);

        $html = $this->actingAs(User::factory()->create())->get(route('prunksitzungen.index'))->assertOk()->getContent();

        $aendern = strpos($html, 'Ändern</a>');
        $platz = strpos($html, 'Platzetiketten drucken');
        $tisch = strpos($html, 'Tischetiketten drucken');
        $loeschen = strpos($html, 'Löschen</button>');
        $this->assertNotFalse($tisch);
        $this->assertTrue($aendern < $platz && $platz < $tisch && $tisch < $loeschen, 'Reihenfolge: Ändern, Platzetiketten, Tischetiketten, Löschen');
        $this->assertStringContainsString('href="'.route('prunksitzungen.tischetiketten', $p).'" target="_blank"', $html);
    }

    public function test_sessions_without_a_seating_plan_have_no_table_label_link(): void
    {
        Prunksitzung::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.index'))->assertDontSee('Tischetiketten drucken');
    }

    public function test_each_table_is_printed_twice_in_ascending_order(): void
    {
        $p = $this->plan([12, 2, 10]);

        $html = $this->actingAs(User::factory()->create())->get(route('prunksitzungen.tischetiketten', $p))
            ->assertOk()
            ->assertSee('6 Etiketten')
            ->assertSee('je Tisch 2 Etiketten')
            ->getContent();

        preg_match_all('/<div class="tischnummer">Tisch (\d+)</', $html, $treffer);
        $this->assertSame(['2', '2', '10', '10', '12', '12'], $treffer[1]);
        $this->assertStringContainsString('1. Prunksitzung', $html);
        $this->assertStringNotContainsString('Platz 2', $html);
    }

    public function test_the_sheet_matches_the_zweckform_l4737rev_layout(): void
    {
        $p = $this->plan(range(1, 20));

        $html = $this->actingAs(User::factory()->create())->get(route('prunksitzungen.tischetiketten', $p))
            ->assertSee('40 Etiketten')
            ->assertSee('auf 2 Bögen')
            ->assertSee('3 × 9 Etiketten je Bogen')
            ->assertSee('Zweckform L4737REV')
            ->assertSee('size: A4 portrait', false)
            ->assertSee('grid-template-columns: repeat(3, 63.5mm)', false)
            ->assertSee('grid-auto-rows: 29.63mm', false)
            ->assertSee('column-gap: 2.54mm', false)
            ->assertSee('row-gap: 0mm', false)
            ->assertSee('padding: 15.1mm 0 0 7.21mm', false)
            ->getContent();

        $this->assertSame(2, substr_count($html, '<div class="blatt">'));
        $this->assertSame(40, substr_count($html, '<div class="etikett '));
    }

    public function test_a_sheet_holds_27_labels(): void
    {
        $user = User::factory()->create();

        // 13 Tische = 26 Etiketten = 1 Bogen, 14 Tische = 28 Etiketten = 2 Bögen
        $this->actingAs($user)->get(route('prunksitzungen.tischetiketten', $this->plan(range(1, 13))))->assertSee('auf 1 Bogen');
        $this->get(route('prunksitzungen.tischetiketten', $this->plan(range(1, 14), Prunksitzung::factory()->create())))->assertSee('auf 2 Bögen');
    }

    public function test_the_form_posts_to_the_table_label_page_with_the_zweckform_defaults(): void
    {
        $p = $this->plan([1]);

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.tischetiketten', $p))
            ->assertSee('action="'.route('prunksitzungen.tischetiketten', $p).'"', false)
            ->assertSee('name="breite" value="63.5"', false)
            ->assertSee('name="hoehe" value="29.63"', false)
            ->assertSee('name="abstand_horizontal" value="2.54"', false)
            ->assertSee('name="rand_links" value="7.21"', false)
            ->assertSee('name="rand_oben" value="15.1"', false)
            ->assertSee('Tischetiketten: 1. Prunksitzung');
    }

    public function test_the_layout_can_be_adjusted(): void
    {
        $p = $this->plan([1]);

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.tischetiketten', ['prunksitzung' => $p, 'breite' => 60, 'hoehe' => 30, 'rand_links' => 8, 'rand_oben' => 14]))
            ->assertOk()
            ->assertSee('repeat(3, 60mm)', false)
            ->assertSee('grid-auto-rows: 30mm', false)
            ->assertSee('padding: 14mm 0 0 8mm', false);
    }

    public function test_too_tall_labels_reduce_the_rows_and_show_a_warning(): void
    {
        $p = $this->plan(range(1, 20));

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.tischetiketten', ['prunksitzung' => $p, 'hoehe' => 35]))
            ->assertOk()
            ->assertSee('passen nur 8 statt 9 Reihen')
            ->assertSee('höchstens 31,32 mm')
            ->assertSee('3 × 8 Etiketten je Bogen');
    }

    public function test_the_default_layout_needs_no_warning(): void
    {
        $p = $this->plan([1]);

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.tischetiketten', $p))
            ->assertDontSee('passen nur')
            ->assertDontSee('breiter als ein A4-Blatt');
    }

    public function test_used_labels_can_be_skipped_up_to_26(): void
    {
        $p = $this->plan([1]);
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get(route('prunksitzungen.tischetiketten', ['prunksitzung' => $p, 'ueberspringen' => 5]))->assertOk()->getContent();
        $this->assertSame(5, substr_count($html, 'class="etikett leer"'));
        $this->assertSame(2, substr_count($html, '<div class="tischnummer">'));

        $this->from(route('prunksitzungen.index'))->get(route('prunksitzungen.tischetiketten', ['prunksitzung' => $p, 'ueberspringen' => 27]))->assertSessionHasErrors('ueberspringen');
    }

    public function test_a_session_without_seats_shows_a_hint(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.tischetiketten', $p))
            ->assertOk()
            ->assertSee('0 Etiketten')
            ->assertSee('Keine Tische vorhanden')
            ->assertDontSee('<div class="blatt">', false);
    }

    public function test_only_the_tables_of_the_chosen_session_are_printed(): void
    {
        $p = $this->plan([1]);
        $this->plan([9], Prunksitzung::factory()->create(['name' => 'Fremd']));

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.tischetiketten', $p))
            ->assertSee('2 Etiketten')
            ->assertDontSee('Tisch 9');
    }

    public function test_the_seat_label_page_is_unchanged(): void
    {
        $p = $this->plan([1]);

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.etiketten', $p))
            ->assertSee('Platzetiketten: 1. Prunksitzung')
            ->assertSee('4 × 12 Etiketten je Bogen')
            ->assertSee('Zweckform L4736REV')
            ->assertSee('erst die linke, dann die rechte Seite')
            ->assertDontSee('class="tischnummer"', false);
    }
}
