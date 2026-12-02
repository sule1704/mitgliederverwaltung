<?php

namespace Tests\Feature;

use App\Models\Bestellposition;
use App\Models\Bestellung;
use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Models\User;
use App\Services\WarenkorbService;
use App\Support\Zusatzplaetze;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WarenkorbTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Prunksitzung, 1: Collection<int, Sitzplatz>}
     */
    private function veranstaltung(string $name, int $plaetze = 4): array
    {
        $p = Prunksitzung::factory()->create(['name' => $name]);
        $sitze = collect();
        for ($platz = 1; $platz <= $plaetze; $platz++) {
            $sitze->push(Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => 1, 'platz' => $platz]));
        }

        return [$p, $sitze];
    }

    /**
     * @param  iterable<Sitzplatz>  $sitze
     */
    private function verkaufen(User $user, Prunksitzung $p, iterable $sitze, string $status = 'verkauft'): TestResponse
    {
        return $this->actingAs($user)->post(route('prunksitzungen.stuhlplan.status', $p), [
            'plaetze' => collect($sitze)->pluck('id')->all(),
            'status' => $status,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('warenkorb.index'))->assertRedirect(route('login'));
        $this->post(route('warenkorb.checkout'))->assertRedirect(route('login'));
    }

    public function test_empty_cart_shows_a_hint_and_zero_in_the_menu(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('warenkorb.index'))
            ->assertOk()
            ->assertSee('Der Warenkorb ist leer')
            ->assertSee('Warenkorb (0)');
    }

    public function test_selling_seats_puts_them_into_the_cart_with_event_name_and_count(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $user = User::factory()->create();

        $this->verkaufen($user, $p, $sitze->take(3))
            ->assertSessionHas('status', '3 Plätze auf „Verkauft“ gesetzt und in den Warenkorb gelegt.');

        $this->assertSame(3, $p->sitzplaetze()->where('status', 'verkauft')->where('warenkorb_user_id', $user->id)->count());

        $this->get(route('warenkorb.index'))
            ->assertOk()
            ->assertSee('1. Prunksitzung')
            ->assertSee('<td>3</td>', false)
            ->assertSee('Tisch 1, Platz 1')
            ->assertSee('Warenkorb (3)');
    }

    public function test_the_cart_collects_seats_from_several_events(): void
    {
        [$p1, $s1] = $this->veranstaltung('1. Prunksitzung');
        [$p2, $s2] = $this->veranstaltung('2. Prunksitzung');
        $user = User::factory()->create();

        $this->verkaufen($user, $p1, $s1->take(2));
        $this->verkaufen($user, $p2, $s2->take(3));

        $positionen = app(WarenkorbService::class)->positionen($user->id);
        $this->assertSame(['1. Prunksitzung' => 2, '2. Prunksitzung' => 3], $positionen->mapWithKeys(fn ($x) => [$x['prunksitzung']->name => $x['anzahl']])->all());

        $this->get(route('warenkorb.index'))->assertSee('Warenkorb (5)')->assertSee('<th>5</th>', false);
    }

    public function test_the_cart_belongs_to_the_user(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $anna = User::factory()->create();
        $bernd = User::factory()->create();

        $this->verkaufen($anna, $p, $sitze->take(2));

        $this->actingAs($bernd)->get(route('warenkorb.index'))->assertSee('Der Warenkorb ist leer')->assertSee('Warenkorb (0)');
    }

    public function test_adding_the_same_seat_twice_does_not_duplicate_it(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $user = User::factory()->create();

        $this->verkaufen($user, $p, $sitze->take(2));
        $this->verkaufen($user, $p, $sitze->take(3))->assertSessionHas('status', '1 Platz auf „Verkauft“ gesetzt und in den Warenkorb gelegt.');

        $this->assertSame(3, app(WarenkorbService::class)->anzahl($user->id));
    }

    public function test_removing_a_position_frees_its_seats_again(): void
    {
        [$p1, $s1] = $this->veranstaltung('1. Prunksitzung');
        [$p2, $s2] = $this->veranstaltung('2. Prunksitzung');
        $user = User::factory()->create();
        $this->verkaufen($user, $p1, $s1->take(2));
        $this->verkaufen($user, $p2, $s2->take(2));

        $this->delete(route('warenkorb.position.destroy', $p1))
            ->assertRedirect(route('warenkorb.index'))
            ->assertSessionHas('status', '1. Prunksitzung wurde aus dem Warenkorb entfernt, 2 Plätze sind wieder frei.');

        $this->assertSame(0, $p1->sitzplaetze()->where('status', 'verkauft')->count());
        $this->assertSame(4, $p1->sitzplaetze()->where('status', 'frei')->whereNull('warenkorb_user_id')->count());
        $this->assertSame(2, $p2->sitzplaetze()->where('status', 'verkauft')->count());
        $this->assertSame(2, app(WarenkorbService::class)->anzahl($user->id));
    }

    public function test_a_removed_seat_can_be_sold_again(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $user = User::factory()->create();
        $this->verkaufen($user, $p, $sitze->take(1));
        $this->delete(route('warenkorb.position.destroy', $p));

        $this->verkaufen($user, $p, $sitze->take(1))->assertSessionHasNoErrors();

        $this->assertSame('verkauft', $sitze[0]->fresh()->status);
    }

    public function test_removing_a_position_restores_a_switched_off_extra_seat(): void
    {
        $p = Prunksitzung::factory()->create();
        $regulaer = [];
        for ($platz = 1; $platz <= 4; $platz++) {
            $regulaer[] = ['tisch' => 1, 'platz' => $platz];
            Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => 1, 'platz' => $platz]);
        }
        foreach (Zusatzplaetze::fuer($regulaer) as $z) {
            Sitzplatz::factory()->create($z + ['prunksitzung_id' => $p->id, 'status' => Sitzplatz::AUS, 'kategorie' => null]);
        }
        $zusatz = $p->sitzplaetze()->where('zusatz', 'vorne')->where('platz', 1)->firstOrFail();
        $reserviert = $p->sitzplaetze()->where('zusatz', '')->where('platz', 2)->firstOrFail();
        $reserviert->update(['status' => 'reserviert']);
        $user = User::factory()->create();

        $this->verkaufen($user, $p, [$zusatz, $reserviert])->assertSessionHasNoErrors();
        $this->assertSame('verkauft', $zusatz->fresh()->status);

        $this->delete(route('warenkorb.position.destroy', $p));

        $this->assertSame(Sitzplatz::AUS, $zusatz->fresh()->status);
        $this->assertSame('frei', $reserviert->fresh()->status);
    }

    public function test_other_users_carts_are_not_touched_when_removing_a_position(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $anna = User::factory()->create();
        $bernd = User::factory()->create();
        $this->verkaufen($anna, $p, $sitze->take(2));
        $this->verkaufen($bernd, $p, $sitze->slice(2, 2));

        $this->actingAs($bernd)->delete(route('warenkorb.position.destroy', $p));

        $this->assertSame(2, app(WarenkorbService::class)->anzahl($anna->id));
        $this->assertSame(0, app(WarenkorbService::class)->anzahl($bernd->id));
    }

    public function test_checkout_buys_the_cart_and_creates_an_order(): void
    {
        [$p1, $s1] = $this->veranstaltung('1. Prunksitzung');
        [$p2, $s2] = $this->veranstaltung('2. Prunksitzung');
        $user = User::factory()->create();
        $this->verkaufen($user, $p1, $s1->take(2));
        $this->verkaufen($user, $p2, $s2->take(1));

        $this->post(route('warenkorb.checkout'))
            ->assertRedirect(route('warenkorb.index'))
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'abgeschlossen: 3 Tickets gekauft'));

        $bestellung = Bestellung::firstOrFail();
        $this->assertSame($user->id, $bestellung->user_id);
        $this->assertSame(3, $bestellung->anzahl_tickets);
        $this->assertEqualsCanonicalizing(['1. Prunksitzung', '2. Prunksitzung'], Bestellposition::pluck('veranstaltung')->all());
        $this->assertSame(2, Bestellposition::where('veranstaltung', '1. Prunksitzung')->value('anzahl'));
        $this->assertStringContainsString('Tisch 1, Platz 1', Bestellposition::where('veranstaltung', '1. Prunksitzung')->value('plaetze'));

        // Plätze bleiben verkauft, verlassen aber den Warenkorb
        $this->assertSame(3, Sitzplatz::where('status', 'verkauft')->where('bestellung_id', $bestellung->id)->whereNull('warenkorb_user_id')->count());
        $this->assertSame(0, app(WarenkorbService::class)->anzahl($user->id));
        $this->get(route('warenkorb.index'))->assertSee('Warenkorb (0)')->assertSee('Der Warenkorb ist leer');
    }

    public function test_checkout_with_an_empty_cart_creates_nothing(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('warenkorb.checkout'))
            ->assertSessionHasErrors('checkout');

        $this->assertSame(0, Bestellung::count());
    }

    public function test_bought_seats_cannot_be_sold_again_or_removed_with_the_cart(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $user = User::factory()->create();
        $this->verkaufen($user, $p, $sitze->take(2));
        $this->post(route('warenkorb.checkout'));

        $this->verkaufen($user, $p, $sitze->take(1))->assertSessionHasErrors('plaetze');
        $this->delete(route('warenkorb.position.destroy', $p))->assertSessionHas('status', fn ($s) => str_contains($s, '0 Plätze sind wieder frei'));

        $this->assertSame(2, $p->sitzplaetze()->where('status', 'verkauft')->count());
    }

    public function test_order_keeps_the_event_name_after_the_event_is_deleted(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $user = User::factory()->create();
        $this->verkaufen($user, $p, $sitze->take(2));
        $this->post(route('warenkorb.checkout'));

        $this->delete(route('prunksitzungen.destroy', $p));

        $this->assertSame('1. Prunksitzung', Bestellposition::firstOrFail()->veranstaltung);
    }

    public function test_seats_in_another_users_cart_cannot_be_changed_or_sold(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $anna = User::factory()->create();
        $bernd = User::factory()->create();
        $this->verkaufen($anna, $p, $sitze->take(1));

        $this->verkaufen($bernd, $p, $sitze->take(1), 'frei')->assertSessionHasErrors('plaetze');
        $this->verkaufen($bernd, $p, $sitze->take(1))->assertSessionHasErrors('plaetze');

        $this->assertSame('verkauft', $sitze[0]->fresh()->status);
        $this->assertSame($anna->id, $sitze[0]->fresh()->warenkorb_user_id);
    }

    public function test_setting_another_status_takes_the_seat_out_of_the_cart(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $user = User::factory()->create();
        $this->verkaufen($user, $p, $sitze->take(2));

        $this->verkaufen($user, $p, $sitze->take(1), 'reserviert')->assertSessionHasNoErrors();

        $this->assertSame('reserviert', $sitze[0]->fresh()->status);
        $this->assertNull($sitze[0]->fresh()->warenkorb_user_id);
        $this->assertSame(1, app(WarenkorbService::class)->anzahl($user->id));
    }

    public function test_seats_imported_as_sold_cannot_be_sold_again(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $sitze[0]->update(['status' => 'verkauft']);

        $this->verkaufen(User::factory()->create(), $p, $sitze->take(2))->assertSessionHasErrors('plaetze');

        $this->assertNull($sitze[1]->fresh()->warenkorb_user_id);
        $this->assertSame('frei', $sitze[1]->fresh()->status);
    }

    public function test_extra_seat_rule_also_applies_when_selling(): void
    {
        $p = Prunksitzung::factory()->create();
        $regulaer = [];
        for ($platz = 1; $platz <= 18; $platz++) {
            $regulaer[] = ['tisch' => 1, 'platz' => $platz];
            Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => 1, 'platz' => $platz]);
        }
        foreach (Zusatzplaetze::fuer($regulaer) as $z) {
            Sitzplatz::factory()->create($z + ['prunksitzung_id' => $p->id, 'status' => Sitzplatz::AUS, 'kategorie' => null]);
        }
        $a1 = $p->sitzplaetze()->where('zusatz', 'vorne')->where('platz', 1)->firstOrFail();
        $a17 = $p->sitzplaetze()->where('zusatz', 'hinten')->where('platz', 17)->firstOrFail();

        $this->verkaufen(User::factory()->create(), $p, [$a1, $a17])->assertSessionHasErrors('plaetze');

        $this->assertSame(Sitzplatz::AUS, $a1->fresh()->status);
    }

    public function test_deleting_a_user_releases_the_seats_in_their_cart(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $kasse = User::factory()->create();
        $this->verkaufen($kasse, $p, $sitze->take(2));

        $this->actingAs($this->administrator())->delete(route('verwaltung.users.destroy', $kasse))->assertRedirect();

        $this->assertSame(0, $p->sitzplaetze()->where('status', 'verkauft')->count());
        $this->assertSame(0, $p->sitzplaetze()->whereNotNull('warenkorb_user_id')->count());
    }

    public function test_the_seating_plan_marks_own_cart_seats(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $user = User::factory()->create();
        $this->verkaufen($user, $p, $sitze->take(1));

        $this->get(route('prunksitzungen.show', $p))
            ->assertSee('class="sitz verkauft warenkorb"', false)
            ->assertSee('im Warenkorb');

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.show', $p))
            ->assertDontSee('class="sitz verkauft warenkorb"', false);
    }

    public function test_the_cart_prices_each_ticket_by_its_category(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung', 6);
        $p->update(['preis_normal' => 15, 'preis_aktiv' => 10, 'preis_frei' => 0]);
        $user = User::factory()->create();

        $this->actingAs($user);
        foreach ([[[0, 1], 'normal'], [[2], 'aktiv'], [[3, 4, 5], 'frei']] as [$indizes, $kategorie]) {
            $this->post(route('prunksitzungen.stuhlplan.status', $p), [
                'plaetze' => collect($indizes)->map(fn ($i) => $sitze[$i]->id)->all(),
                'status' => 'verkauft',
                'kategorie' => $kategorie,
            ]);
        }

        $position = app(WarenkorbService::class)->positionen($user->id)->first();
        $this->assertSame(6, $position['anzahl']);
        $this->assertSame(40.0, $position['summe']);
        $this->assertSame(['normal' => 2, 'aktiv' => 1, 'frei' => 3], array_map(fn ($z) => $z['anzahl'], $position['kategorien']));

        $this->get(route('warenkorb.index'))
            ->assertSee('40,00 €')
            ->assertSee('2 × Normal à 15,00 €')
            ->assertSee('1 × Aktiv à 10,00 €')
            ->assertSee('3 × Frei à 0,00 €')
            ->assertSee('Checkout (6 Tickets kaufen, 40,00 €)');
    }

    public function test_the_cart_total_adds_up_over_several_events(): void
    {
        [$p1, $s1] = $this->veranstaltung('1. Prunksitzung');
        [$p2, $s2] = $this->veranstaltung('2. Prunksitzung');
        $p1->update(['preis_normal' => 15]);
        $p2->update(['preis_normal' => 20]);
        $user = User::factory()->create();

        $this->verkaufen($user, $p1, $s1->take(2));
        $this->verkaufen($user, $p2, $s2->take(1));

        $this->get(route('warenkorb.index'))->assertSee('50,00 €')->assertSee('Checkout (3 Tickets kaufen, 50,00 €)');
    }

    public function test_selling_again_with_another_category_updates_seats_already_in_the_cart(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $p->update(['preis_normal' => 15, 'preis_aktiv' => 10]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitze[0]->id], 'status' => 'verkauft', 'kategorie' => 'normal']);
        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitze[0]->id], 'status' => 'verkauft', 'kategorie' => 'aktiv'])
            ->assertSessionHasNoErrors();

        $this->assertSame('aktiv', $sitze[0]->fresh()->kategorie);
        $this->assertSame(10.0, app(WarenkorbService::class)->positionen($user->id)->first()['summe']);
        $this->assertSame(1, app(WarenkorbService::class)->anzahl($user->id));
    }

    public function test_checkout_stores_prices_as_they_were_at_purchase_time(): void
    {
        [$p, $sitze] = $this->veranstaltung('1. Prunksitzung');
        $p->update(['preis_normal' => 15, 'preis_aktiv' => 10]);
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitze[0]->id, $sitze[1]->id], 'status' => 'verkauft', 'kategorie' => 'normal']);
        $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitze[2]->id], 'status' => 'verkauft', 'kategorie' => 'aktiv']);

        $this->post(route('warenkorb.checkout'))->assertSessionHas('status', fn ($s) => str_contains($s, 'Summe 40,00 €'));

        $p->update(['preis_normal' => 99]);

        $bestellung = Bestellung::firstOrFail();
        $this->assertSame('40.00', $bestellung->summe);
        $position = Bestellposition::firstOrFail();
        $this->assertSame('40.00', $position->summe);
        $this->assertSame(['normal' => ['anzahl' => 2, 'einzelpreis' => 15, 'summe' => 30], 'aktiv' => ['anzahl' => 1, 'einzelpreis' => 10, 'summe' => 10]], $position->kategorien);
    }
}
