<?php

namespace Tests\Feature;

use App\Models\Bestellung;
use App\Models\Prunksitzung;
use App\Models\Role;
use App\Models\Sitzplatz;
use App\Models\User;
use App\Services\WarenkorbService;
use App\Support\Zusatzplaetze;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BestellungStornoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Prunksitzung, 1: Collection<int, Sitzplatz>}
     */
    private function veranstaltung(string $name = '1. Prunksitzung', int $plaetze = 4): array
    {
        $p = Prunksitzung::factory()->create(['name' => $name, 'preis_normal' => 15, 'preis_aktiv' => 10, 'preis_frei' => 0]);
        $sitze = collect();
        for ($platz = 1; $platz <= $plaetze; $platz++) {
            $sitze->push(Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => 1, 'platz' => $platz]));
        }

        return [$p, $sitze];
    }

    /**
     * @param  iterable<Sitzplatz>  $sitze
     */
    private function kaufen(User $user, Prunksitzung $p, iterable $sitze, string $kategorie = 'normal'): Bestellung
    {
        $this->actingAs($user)->post(route('prunksitzungen.stuhlplan.status', $p), [
            'plaetze' => collect($sitze)->pluck('id')->all(),
            'status' => 'verkauft',
            'kategorie' => $kategorie,
        ]);
        $this->post(route('warenkorb.checkout'));

        return Bestellung::latest('id')->firstOrFail();
    }

    private function stornieren(Bestellung $bestellung, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->kassierer())->post(route('bestellungen.stornieren', $bestellung));
    }

    public function test_guests_cannot_cancel(): void
    {
        $bestellung = Bestellung::factory()->create();

        $this->post(route('bestellungen.stornieren', $bestellung))->assertRedirect(route('login'));

        $this->assertFalse($bestellung->fresh()->istStorniert());
    }

    public function test_cancelling_frees_the_seats_and_marks_the_order(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $kasse = User::factory()->create(['name' => 'kasse']);
        $bestellung = $this->kaufen($kasse, $p, $sitze->take(3));
        $admin = $this->administrator();

        $this->stornieren($bestellung, $admin)
            ->assertRedirect(route('bestellungen.index'))
            ->assertSessionHas('status', 'Bestellung Nr. '.$bestellung->id.' storniert: 3 Plätze sind wieder frei.');

        $bestellung->refresh();
        $this->assertTrue($bestellung->istStorniert());
        $this->assertSame($admin->id, $bestellung->storniert_von_user_id);
        // alle vier Plätze sind frei und gehören zu keiner Bestellung mehr (drei freigegeben, einer war nie verkauft)
        $this->assertSame(4, $p->sitzplaetze()->where('status', 'frei')->whereNull('bestellung_id')->whereNull('warenkorb_user_id')->count());
        $this->assertSame(0, Sitzplatz::where('bestellung_id', $bestellung->id)->count());
        $this->assertSame(0, $p->sitzplaetze()->where('status', 'verkauft')->count());
    }

    public function test_the_order_is_kept_with_its_positions_and_marked_in_the_list(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $bestellung = $this->kaufen(User::factory()->create(), $p, $sitze->take(2));
        $chef = $this->administrator();
        $chef->update(['name' => 'chef']);
        $this->stornieren($bestellung, $chef);

        $this->assertSame(1, $bestellung->positionen()->count());
        $this->get(route('bestellungen.index'))
            ->assertOk()
            ->assertSee('1. Prunksitzung')
            ->assertSee('storniert am')
            ->assertSee('von chef')
            ->assertDontSee(route('bestellungen.stornieren', $bestellung), false);
    }

    public function test_cancelled_orders_do_not_count_towards_the_totals(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $user = User::factory()->create();
        $erste = $this->kaufen($user, $p, $sitze->take(2));
        $this->kaufen($user, $p, $sitze->slice(2, 1));
        $this->stornieren($erste);

        $this->get(route('bestellungen.index'))
            ->assertSee('1 Bestellung · 1 Tickets · Umsatz 15,00 € · 1 storniert (nicht mitgezählt)');
    }

    public function test_an_active_order_offers_the_cancel_button_with_a_confirmation(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $bestellung = $this->kaufen(User::factory()->create(), $p, $sitze->take(2));

        $this->actingAs($this->kassierer())->get(route('bestellungen.index'))
            ->assertSee(route('bestellungen.stornieren', $bestellung), false)
            ->assertSee('Stornieren')
            ->assertSee('wirklich stornieren? Die Plätze werden wieder frei.');
    }

    public function test_an_order_cannot_be_cancelled_twice(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $bestellung = $this->kaufen(User::factory()->create(), $p, $sitze->take(2));
        $this->stornieren($bestellung);

        // Die Plätze werden zwischendurch neu verkauft; ein zweites Storno darf sie nicht erneut freigeben.
        $this->kaufen(User::factory()->create(), $p, $sitze->take(1));
        $this->stornieren($bestellung)->assertSessionHasErrors('storno');

        $this->assertSame('verkauft', $sitze[0]->fresh()->status);
    }

    public function test_other_orders_are_not_touched(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $user = User::factory()->create();
        $erste = $this->kaufen($user, $p, $sitze->take(2));
        $zweite = $this->kaufen($user, $p, $sitze->slice(2, 2));

        $this->stornieren($erste);

        $this->assertFalse($zweite->fresh()->istStorniert());
        $this->assertSame(2, $p->sitzplaetze()->where('status', 'verkauft')->where('bestellung_id', $zweite->id)->count());
    }

    public function test_freed_seats_can_be_sold_again(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $user = User::factory()->create();
        $bestellung = $this->kaufen($user, $p, $sitze->take(2));
        $this->stornieren($bestellung);

        $neu = $this->kaufen($user, $p, $sitze->take(2), 'aktiv');

        $this->assertNotSame($bestellung->id, $neu->id);
        $this->assertSame('20.00', $neu->summe);
    }

    public function test_seats_of_a_completed_order_cannot_be_changed_by_hand(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $bestellung = $this->kaufen(User::factory()->create(), $p, $sitze->take(2));

        foreach (['frei', 'reserviert', 'gesperrt', 'verkauft'] as $status) {
            $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitze[0]->id], 'status' => $status])
                ->assertSessionHasErrors('plaetze');
        }

        $this->assertSame('verkauft', $sitze[0]->fresh()->status);
        $this->assertSame($bestellung->id, $sitze[0]->fresh()->bestellung_id);
    }

    public function test_cancelling_restores_a_switched_off_extra_seat(): void
    {
        $p = Prunksitzung::factory()->create();
        $regulaer = [];
        for ($platz = 1; $platz <= 4; $platz++) {
            $regulaer[] = ['tisch' => 1, 'platz' => $platz];
            Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => 1, 'platz' => $platz]);
        }
        foreach (Zusatzplaetze::fuer($regulaer) as $z) {
            Sitzplatz::factory()->create($z + ['prunksitzung_id' => $p->id, 'status' => Sitzplatz::AUS, 'kategorie' => 'normal']);
        }
        $zusatz = $p->sitzplaetze()->where('zusatz', 'vorne')->where('platz', 1)->firstOrFail();
        $regulaerPlatz = $p->sitzplaetze()->where('zusatz', '')->where('platz', 2)->firstOrFail();

        $bestellung = $this->kaufen(User::factory()->create(), $p, [$zusatz, $regulaerPlatz]);
        $this->assertSame('verkauft', $zusatz->fresh()->status);

        $this->stornieren($bestellung);

        $this->assertSame(Sitzplatz::AUS, $zusatz->fresh()->status);
        $this->assertSame('frei', $regulaerPlatz->fresh()->status);
    }

    public function test_cancelling_works_when_the_seating_plan_no_longer_exists(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $bestellung = $this->kaufen(User::factory()->create(), $p, $sitze->take(2));
        $p->sitzplaetze()->delete();

        $this->stornieren($bestellung)->assertSessionHas('status', 'Bestellung Nr. '.$bestellung->id.' storniert: 0 Plätze sind wieder frei.');

        $this->assertTrue($bestellung->fresh()->istStorniert());
    }

    public function test_the_cart_is_not_affected_by_a_cancellation(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $user = User::factory()->create();
        $bestellung = $this->kaufen($user, $p, $sitze->take(2));
        $this->actingAs($user)->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitze[2]->id], 'status' => 'verkauft']);

        $this->stornieren($bestellung);

        $this->assertSame(1, app(WarenkorbService::class)->anzahl($user->id));
    }

    public function test_users_without_a_role_cannot_cancel(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $bestellung = $this->kaufen(User::factory()->create(), $p, $sitze->take(2));

        $this->stornieren($bestellung, User::factory()->create())->assertForbidden();

        $this->assertFalse($bestellung->fresh()->istStorniert());
        $this->assertSame(2, $p->sitzplaetze()->where('status', 'verkauft')->where('bestellung_id', $bestellung->id)->count());
    }

    public function test_the_seller_cannot_cancel_their_own_order_without_the_role(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $verkaeufer = User::factory()->create();
        $bestellung = $this->kaufen($verkaeufer, $p, $sitze->take(2));

        $this->stornieren($bestellung, $verkaeufer)->assertForbidden();
    }

    public function test_users_with_another_role_cannot_cancel(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $bestellung = $this->kaufen(User::factory()->create(), $p, $sitze->take(2));
        $user = User::factory()->create();
        $user->roles()->attach(Role::factory()->create(['name' => 'Schriftführer']));

        $this->stornieren($bestellung, $user)->assertForbidden();
    }

    public function test_cashiers_and_administrators_can_cancel(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $erste = $this->kaufen(User::factory()->create(), $p, $sitze->take(1));
        $zweite = $this->kaufen(User::factory()->create(), $p, $sitze->slice(1, 1));

        $this->stornieren($erste, $this->kassierer())->assertSessionHasNoErrors()->assertRedirect(route('bestellungen.index'));
        $this->stornieren($zweite, $this->administrator())->assertSessionHasNoErrors()->assertRedirect(route('bestellungen.index'));

        $this->assertTrue($erste->fresh()->istStorniert());
        $this->assertTrue($zweite->fresh()->istStorniert());
    }

    public function test_the_cancel_button_is_only_shown_to_permitted_users(): void
    {
        [$p, $sitze] = $this->veranstaltung();
        $bestellung = $this->kaufen(User::factory()->create(), $p, $sitze->take(1));
        $url = route('bestellungen.stornieren', $bestellung);

        $this->actingAs(User::factory()->create())->get(route('bestellungen.index'))->assertOk()->assertDontSee($url, false)->assertDontSee('Stornieren');
        $this->actingAs($this->kassierer())->get(route('bestellungen.index'))->assertSee($url, false);
        $this->actingAs($this->administrator())->get(route('bestellungen.index'))->assertSee($url, false);
    }

    public function test_everyone_can_still_see_the_order_list(): void
    {
        $this->actingAs(User::factory()->create())->get(route('bestellungen.index'))->assertOk();
    }

    public function test_permission_helper_matches_the_roles(): void
    {
        $this->assertFalse(User::factory()->create()->canCancelOrders());
        $this->assertTrue($this->kassierer()->canCancelOrders());
        $this->assertTrue($this->administrator()->canCancelOrders());
    }
}
