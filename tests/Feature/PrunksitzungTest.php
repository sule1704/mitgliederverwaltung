<?php

namespace Tests\Feature;

use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrunksitzungTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return array_merge([
            'name' => '1. Prunksitzung',
            'datum' => '2028-01-29',
            'einlass' => '18:30',
            'beginn' => '19:31',
            'preis_normal' => '15,00',
            'preis_aktiv' => '10',
            'preis_frei' => '0',
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('prunksitzungen.index'))->assertRedirect(route('login'));
        $this->get(route('prunksitzungen.create'))->assertRedirect(route('login'));
    }

    public function test_menu_links_the_session_list_and_the_list_offers_creating(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertSee('Prunksitzungsliste')
            ->assertSee(route('prunksitzungen.index'), false)
            ->assertDontSee('Prunksitzung erzeugen')
            ->assertDontSee('ändern / löschen');

        $this->get(route('prunksitzungen.index'))
            ->assertSee('Prunksitzung erzeugen')
            ->assertSee(route('prunksitzungen.create'), false);
    }

    public function test_the_second_database_is_used(): void
    {
        $this->assertSame('veranstaltungen', (new Prunksitzung)->getConnectionName());
        $this->assertSame('veranstaltungen', (new Sitzplatz)->getConnectionName());
    }

    public function test_default_name_counts_up(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('prunksitzungen.create'))->assertSee('value="1. Prunksitzung"', false);

        Prunksitzung::factory()->create(['name' => '1. Prunksitzung']);
        Prunksitzung::factory()->create(['name' => '2. Prunksitzung']);
        Prunksitzung::factory()->create(['name' => 'Kinderfasching']);

        $this->get(route('prunksitzungen.create'))->assertSee('value="3. Prunksitzung"', false);
    }

    public function test_default_times_come_from_the_latest_session(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.create'))
            ->assertSee('value="18:30"', false)
            ->assertSee('value="19:31"', false);

        Prunksitzung::factory()->create(['datum' => '2030-01-01', 'einlass' => '17:00:00', 'beginn' => '18:11:00']);

        $this->get(route('prunksitzungen.create'))
            ->assertSee('value="17:00"', false)
            ->assertSee('value="18:11"', false);
    }

    public function test_session_can_be_created(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('prunksitzungen.store'), $this->data())
            ->assertRedirect();

        $p = Prunksitzung::where('name', '1. Prunksitzung')->firstOrFail();
        $this->assertSame('2028-01-29', $p->datum->toDateString());
        $this->assertSame('18:30', $p->einlassKurz());
        $this->assertSame('19:31', $p->beginnKurz());
    }

    public function test_validation(): void
    {
        $user = User::factory()->create();
        Prunksitzung::factory()->create(['name' => 'Doppelt']);

        $this->actingAs($user)->post(route('prunksitzungen.store'), [])->assertSessionHasErrors(['name', 'datum', 'einlass', 'beginn']);
        $this->post(route('prunksitzungen.store'), $this->data(['name' => 'Doppelt']))->assertSessionHasErrors('name');
        $this->post(route('prunksitzungen.store'), $this->data(['einlass' => '20:00', 'beginn' => '19:00']))->assertSessionHasErrors('beginn');
        $this->post(route('prunksitzungen.store'), $this->data(['saalaufteilung' => '3;4']))->assertSessionHasErrors('saalaufteilung');
        $this->post(route('prunksitzungen.store'), $this->data(['name' => 'Gut', 'saalaufteilung' => '3,4/2,4/3,4']))->assertSessionHasNoErrors();
    }

    public function test_session_can_be_updated_keeping_its_own_name(): void
    {
        $p = Prunksitzung::factory()->create(['name' => '1. Prunksitzung']);

        $this->actingAs(User::factory()->create())
            ->put(route('prunksitzungen.update', $p), $this->data(['datum' => '2029-02-02']))
            ->assertRedirect(route('prunksitzungen.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('2029-02-02', $p->fresh()->datum->toDateString());
    }

    public function test_deleting_a_session_removes_its_seats(): void
    {
        $p = Prunksitzung::factory()->create();
        $sitz = Sitzplatz::factory()->create(['prunksitzung_id' => $p->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('prunksitzungen.destroy', $p))
            ->assertRedirect(route('prunksitzungen.index'));

        $this->assertModelMissing($p);
        $this->assertModelMissing($sitz);
    }

    public function test_index_lists_sessions_with_seat_counts(): void
    {
        $p = Prunksitzung::factory()->create(['name' => '5. Prunksitzung', 'datum' => '2028-01-29']);
        Sitzplatz::factory()->count(3)->create(['prunksitzung_id' => $p->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.index'))
            ->assertOk()
            ->assertSee('5. Prunksitzung')
            ->assertSee('29.01.2028')
            ->assertSee('18:30');
    }

    public function test_show_renders_the_seating_plan(): void
    {
        $p = Prunksitzung::factory()->create(['saalaufteilung' => '1,1']);
        foreach ([[1, 1], [1, 2], [2, 3]] as [$tisch, $platz]) {
            Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => $tisch, 'platz' => $platz, 'status' => $platz === 3 ? 'verkauft' : 'frei']);
        }

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.show', $p))
            ->assertOk()
            ->assertSee('3 Plätze')
            ->assertSee('class="sitz frei"', false)
            ->assertSee('class="sitz verkauft"', false)
            ->assertSee('title="Tisch 2, Platz 3', false);
    }

    public function test_show_without_plan_points_to_the_import_in_the_list(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.show', $p))
            ->assertOk()
            ->assertSee('Noch kein Stuhlplan importiert')
            ->assertSee(route('prunksitzungen.index'), false)
            ->assertDontSee('type="file"', false)
            ->assertDontSee(route('prunksitzungen.stuhlplan.import', $p), false);
    }

    public function test_list_offers_the_import_dialog_per_session(): void
    {
        $leer = Prunksitzung::factory()->create(['name' => '1. Prunksitzung']);
        $mitPlan = Prunksitzung::factory()->create(['name' => '2. Prunksitzung']);
        Sitzplatz::factory()->count(3)->create(['prunksitzung_id' => $mitPlan->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.index'))
            ->assertOk()
            ->assertSee('<dialog id="importDialog"', false)
            ->assertSee('type="file" name="datei"', false)
            ->assertSee('data-action="'.route('prunksitzungen.stuhlplan.import', $leer).'" data-name="1. Prunksitzung" data-count="0">Stuhlplan importieren', false)
            ->assertSee('data-action="'.route('prunksitzungen.stuhlplan.import', $mitPlan).'" data-name="2. Prunksitzung" data-count="3">Importieren', false)
            ->assertSee(route('prunksitzungen.show', $mitPlan), false);
    }

    public function test_the_stuhlplan_link_only_appears_for_sessions_with_a_plan(): void
    {
        $leer = Prunksitzung::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.index'))
            ->assertDontSee('href="'.route('prunksitzungen.show', $leer).'">Stuhlplan<', false);
    }

    public function test_seating_plan_can_be_deleted(): void
    {
        $p = Prunksitzung::factory()->create();
        Sitzplatz::factory()->count(2)->create(['prunksitzung_id' => $p->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('prunksitzungen.stuhlplan.destroy', $p))
            ->assertRedirect(route('prunksitzungen.show', $p));

        $this->assertSame(0, $p->sitzplaetze()->count());
        $this->assertModelExists($p);
    }

    public function test_show_has_status_toolbar_and_seat_ids(): void
    {
        $p = Prunksitzung::factory()->create();
        $sitz = Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => 1, 'platz' => 2]);

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.show', $p))
            ->assertSee('data-id="'.$sitz->id.'"', false)
            ->assertSee(route('prunksitzungen.stuhlplan.status', $p), false)
            ->assertSee('Status setzen');
    }

    public function test_selected_seats_get_the_new_status(): void
    {
        $p = Prunksitzung::factory()->create();
        [$a, $b, $c] = Sitzplatz::factory()->count(3)->create(['prunksitzung_id' => $p->id]);

        $this->actingAs(User::factory()->create())
            ->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$a->id, $b->id], 'status' => 'reserviert'])
            ->assertRedirect(route('prunksitzungen.show', $p))
            ->assertSessionHas('status', '2 Plätze auf „Reserviert“ gesetzt.');

        $this->assertSame('reserviert', $a->fresh()->status);
        $this->assertSame('reserviert', $b->fresh()->status);
        $this->assertSame('frei', $c->fresh()->status);

        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$a->id], 'status' => 'verkauft'])
            ->assertSessionHas('status', '1 Platz auf „Verkauft“ gesetzt und in den Warenkorb gelegt.');
        $this->assertSame('verkauft', $a->fresh()->status);

        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$a->id], 'status' => 'frei']);
        $this->assertSame('frei', $a->fresh()->status);
    }

    public function test_seats_of_other_sessions_are_not_changed(): void
    {
        $p = Prunksitzung::factory()->create();
        $fremd = Sitzplatz::factory()->create(['prunksitzung_id' => Prunksitzung::factory()->create()->id]);

        $this->actingAs(User::factory()->create())
            ->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$fremd->id], 'status' => 'gesperrt'])
            ->assertSessionHas('status', '0 Plätze auf „Gesperrt“ gesetzt.');

        $this->assertSame('frei', $fremd->fresh()->status);
    }

    public function test_status_change_is_validated(): void
    {
        $p = Prunksitzung::factory()->create();
        $sitz = Sitzplatz::factory()->create(['prunksitzung_id' => $p->id]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('prunksitzungen.stuhlplan.status', $p), ['status' => 'reserviert'])->assertSessionHasErrors('plaetze');
        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [], 'status' => 'reserviert'])->assertSessionHasErrors('plaetze');
        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitz->id], 'status' => 'kaputt'])->assertSessionHasErrors('status');
        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => ['x'], 'status' => 'frei'])->assertSessionHasErrors('plaetze.0');

        $this->assertSame('frei', $sitz->fresh()->status);
    }

    public function test_guests_cannot_change_seat_status(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [1], 'status' => 'frei'])->assertRedirect(route('login'));
    }

    public function test_counts_in_the_legend_follow_the_status_changes(): void
    {
        $p = Prunksitzung::factory()->create();
        $sitze = Sitzplatz::factory()->count(3)->create(['prunksitzung_id' => $p->id]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitze[0]->id], 'status' => 'verkauft']);

        $this->get(route('prunksitzungen.show', $p))
            ->assertSee('Frei (2)')
            ->assertSee('Verkauft (1)');
    }

    public function test_times_are_entered_as_24_hour_text_fields(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.create'))
            ->assertDontSee('type="time"', false)
            ->assertSee('Einlass (24 Std., HH:MM)')
            ->assertSee('placeholder="18:30"', false);
    }

    public function test_various_time_notations_are_normalised(): void
    {
        $user = User::factory()->create();

        foreach ([['1830', '1931', '18:30', '19:31'], ['9.05', '19,31', '09:05', '19:31'], ['8:00', '19:31', '08:00', '19:31']] as $i => [$einlass, $beginn, $erwartetEinlass, $erwartetBeginn]) {
            $this->actingAs($user)
                ->post(route('prunksitzungen.store'), $this->data(['name' => "Sitzung {$i}", 'einlass' => $einlass, 'beginn' => $beginn]))
                ->assertSessionHasNoErrors();

            $p = Prunksitzung::where('name', "Sitzung {$i}")->firstOrFail();
            $this->assertSame($erwartetEinlass, $p->einlassKurz());
            $this->assertSame($erwartetBeginn, $p->beginnKurz());
        }
    }

    public function test_invalid_times_are_rejected(): void
    {
        $user = User::factory()->create();

        foreach (['25:00', '18:60', '6:30 PM', 'abc', '1'] as $zeit) {
            $this->actingAs($user)
                ->post(route('prunksitzungen.store'), $this->data(['name' => 'X'.md5($zeit), 'einlass' => $zeit, 'beginn' => '23:00']))
                ->assertSessionHasErrors('einlass');
        }
    }

    public function test_create_form_prefills_the_hall_layout(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.create'))
            ->assertSee('value="3,4/2,4/3,4"', false);
    }

    public function test_plan_without_own_layout_puts_table_14_into_the_third_row_and_aligns_right(): void
    {
        $p = Prunksitzung::factory()->create(['saalaufteilung' => null]);
        for ($tisch = 1; $tisch <= 20; $tisch++) {
            Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => $tisch, 'platz' => $tisch * 2]);
        }

        $html = $this->actingAs(User::factory()->create())->get(route('prunksitzungen.show', $p))->assertOk()->getContent();

        $reihen = explode('<div class="saal-reihe">', $html);
        $this->assertCount(4, $reihen); // Text vor der ersten Reihe + 3 Reihen
        $this->assertStringContainsString('Tisch 14,', $reihen[3]);
        $this->assertStringNotContainsString('Tisch 14,', $reihen[2]);
        // Reihe 2 hat links einen leeren Platzhalter, damit die zwei Tische rechtsbündig stehen.
        $this->assertSame(1, substr_count($reihen[2], 'tisch-leer'));
        $this->assertSame(0, substr_count($reihen[1], 'tisch-leer'));
    }

    public function test_create_form_has_the_three_price_fields(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.create'))
            ->assertSee('Ticketpreise')
            ->assertSee('name="preis_normal"', false)
            ->assertSee('name="preis_aktiv"', false)
            ->assertSee('name="preis_frei"', false)
            ->assertSee('value="0.00"', false);
    }

    public function test_prices_are_prefilled_from_the_latest_session(): void
    {
        Prunksitzung::factory()->create(['datum' => '2030-01-01', 'preis_normal' => 17.5, 'preis_aktiv' => 9, 'preis_frei' => 0]);

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.create'))
            ->assertSee('value="17.50"', false)
            ->assertSee('value="9.00"', false);
    }

    public function test_prices_are_saved_with_comma_or_point(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('prunksitzungen.store'), $this->data(['preis_normal' => '12,50', 'preis_aktiv' => '8.5 €', 'preis_frei' => '0,00']))
            ->assertSessionHasNoErrors();

        $p = Prunksitzung::where('name', '1. Prunksitzung')->firstOrFail();
        $this->assertSame('12.50', $p->preis_normal);
        $this->assertSame('8.50', $p->preis_aktiv);
        $this->assertSame('0.00', $p->preis_frei);
        $this->assertSame('8.50', $p->preisFuer('aktiv'));
        $this->assertSame('0.00', $p->preisFuer('frei'));
        $this->assertSame('12.50', $p->preisFuer('irgendwas'));
    }

    public function test_prices_are_required_and_must_not_be_negative_or_text(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('prunksitzungen.store'), $this->data(['preis_normal' => '', 'preis_aktiv' => '', 'preis_frei' => '']))
            ->assertSessionHasErrors(['preis_normal', 'preis_aktiv', 'preis_frei']);
        $this->post(route('prunksitzungen.store'), $this->data(['preis_normal' => '-1']))->assertSessionHasErrors('preis_normal');
        $this->post(route('prunksitzungen.store'), $this->data(['preis_aktiv' => 'gratis']))->assertSessionHasErrors('preis_aktiv');
        $this->post(route('prunksitzungen.store'), $this->data(['preis_frei' => '1,234']))->assertSessionHasErrors('preis_frei');
    }

    public function test_prices_can_be_changed_and_are_shown(): void
    {
        $p = Prunksitzung::factory()->create(['name' => '1. Prunksitzung']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('prunksitzungen.update', $p), $this->data(['preis_normal' => '19,90', 'preis_aktiv' => '12', 'preis_frei' => '0']))
            ->assertSessionHasNoErrors();

        $this->get(route('prunksitzungen.index'))->assertSee('19,90 € / 12,00 € / 0,00 €');
        $this->get(route('prunksitzungen.show', $p))->assertSee('Normal 19,90 €, Aktiv 12,00 €, Frei 0,00 €');
    }

    public function test_the_ticket_category_is_chosen_when_selling(): void
    {
        $p = Prunksitzung::factory()->create(['preis_normal' => 15, 'preis_aktiv' => 10, 'preis_frei' => 0]);
        [$a, $b, $c] = Sitzplatz::factory()->count(3)->create(['prunksitzung_id' => $p->id]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('prunksitzungen.show', $p))
            ->assertSee('name="kategorie"', false)
            ->assertSee('Normal (15,00 €)')
            ->assertSee('Aktiv (10,00 €)')
            ->assertSee('Frei (0,00 €)');

        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$a->id], 'status' => 'verkauft', 'kategorie' => 'aktiv']);
        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$b->id], 'status' => 'verkauft', 'kategorie' => 'frei']);
        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$c->id], 'status' => 'verkauft']);

        $this->assertSame('aktiv', $a->fresh()->kategorie);
        $this->assertSame('frei', $b->fresh()->kategorie);
        $this->assertSame('normal', $c->fresh()->kategorie);
    }

    public function test_the_category_is_not_changed_by_other_statuses_and_invalid_ones_are_rejected(): void
    {
        $p = Prunksitzung::factory()->create();
        $sitz = Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'kategorie' => 'normal']);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitz->id], 'status' => 'reserviert', 'kategorie' => 'aktiv']);
        $this->assertSame('normal', $sitz->fresh()->kategorie);

        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitz->id], 'status' => 'verkauft', 'kategorie' => 'vip'])
            ->assertSessionHasErrors('kategorie');
        $this->assertSame('reserviert', $sitz->fresh()->status);
    }
}
