<?php

namespace Tests\Feature;

use App\Models\Bestellposition;
use App\Models\Bestellung;
use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BestellungTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('bestellungen.index'))->assertRedirect(route('login'));
    }

    public function test_menu_links_to_the_orders(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertSee('Bestellungen')
            ->assertSee(route('bestellungen.index'), false);
    }

    public function test_empty_list_shows_a_hint(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('bestellungen.index'))
            ->assertOk()
            ->assertSee('Noch keine Bestellung abgeschlossen')
            ->assertSee('0 Bestellungen · 0 Tickets · Umsatz 0,00 €');
    }

    public function test_an_order_from_the_checkout_appears_in_the_list(): void
    {
        $p = Prunksitzung::factory()->create(['name' => '1. Prunksitzung', 'preis_normal' => 15, 'preis_aktiv' => 10, 'preis_frei' => 0]);
        $sitze = Sitzplatz::factory()->count(4)->sequence(
            ['tisch' => 1, 'platz' => 1], ['tisch' => 1, 'platz' => 2], ['tisch' => 1, 'platz' => 3], ['tisch' => 2, 'platz' => 21],
        )->create(['prunksitzung_id' => $p->id]);
        $kasse = User::factory()->create(['name' => 'kasse']);

        $this->actingAs($kasse);
        foreach ([[0, 'normal'], [1, 'normal'], [2, 'aktiv'], [3, 'frei']] as [$i, $kategorie]) {
            $this->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => [$sitze[$i]->id], 'status' => 'verkauft', 'kategorie' => $kategorie]);
        }
        $this->post(route('warenkorb.checkout'))->assertSessionHas('status', fn ($s) => str_contains($s, 'Summe 40,00 €'));

        $this->get(route('bestellungen.index'))
            ->assertOk()
            ->assertSee('kasse')
            ->assertSee('1. Prunksitzung')
            ->assertSee('4 Tickets, 40,00 €')
            ->assertSee('2 × Normal à 15,00 €')
            ->assertSee('1 × Aktiv à 10,00 €')
            ->assertSee('1 × Frei à 0,00 €')
            ->assertSee('Tisch 2, Platz 21')
            ->assertSee('1 Bestellung · 4 Tickets · Umsatz 40,00 €');
    }

    public function test_orders_of_all_users_are_listed_newest_first_with_totals(): void
    {
        $anna = User::factory()->create(['name' => 'anna']);
        $erste = Bestellung::factory()->create(['user_id' => $anna->id, 'anzahl_tickets' => 2, 'summe' => 30]);
        $zweite = Bestellung::factory()->create(['user_id' => User::factory()->create(['name' => 'bernd'])->id, 'anzahl_tickets' => 3, 'summe' => 25.5]);
        Bestellposition::factory()->create(['bestellung_id' => $erste->id, 'veranstaltung' => 'Erste Sitzung']);
        Bestellposition::factory()->create(['bestellung_id' => $zweite->id, 'veranstaltung' => 'Zweite Sitzung']);

        $html = $this->actingAs($anna)->get(route('bestellungen.index'))->assertOk()
            ->assertSee('2 Bestellungen · 5 Tickets · Umsatz 55,50 €')
            ->getContent();

        $this->assertLessThan(strpos($html, 'Erste Sitzung'), strpos($html, 'Zweite Sitzung'));
        $this->assertStringContainsString('bernd', $html);
    }

    public function test_deleted_users_are_labelled(): void
    {
        $bestellung = Bestellung::factory()->create(['user_id' => 9999]);
        Bestellposition::factory()->create(['bestellung_id' => $bestellung->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('bestellungen.index'))
            ->assertSee('gelöschter Benutzer (#9999)');
    }

    public function test_the_list_is_paginated(): void
    {
        Bestellung::factory()->count(55)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('bestellungen.index'))
            ->assertSee('55 Bestellungen')
            ->assertSee('page=2', false);

        $this->get(route('bestellungen.index', ['page' => 2]))->assertOk();
    }
}
