<?php

namespace Tests\Feature;

use App\Models\Bestellung;
use App\Models\BestellungMitglied;
use App\Models\Mitglied;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BestellungStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_orders_are_unpaid_and_the_status_column_follows_the_user_column(): void
    {
        $bestellung = Bestellung::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->assertSame(Bestellung::UNBEZAHLT, $bestellung->fresh()->status);

        $html = $this->actingAs($this->administrator())->get(route('bestellungen.index'))->assertOk()->assertSee('Unbezahlt')->getContent();
        $this->assertMatchesRegularExpression('#<th>Benutzer</th><th>Status</th><th>Positionen</th>#', $html);
    }

    public function test_the_status_moves_from_unpaid_to_paid_to_printed(): void
    {
        $bestellung = Bestellung::factory()->create();

        $this->actingAs($this->kassierer())->post(route('bestellungen.gedruckt', $bestellung))->assertSessionHasErrors('status');
        $this->assertSame('unbezahlt', $bestellung->fresh()->status);

        $this->post(route('bestellungen.bezahlt', $bestellung))->assertRedirect(route('bestellungen.index'))->assertSessionHasNoErrors();
        $this->assertSame('bezahlt', $bestellung->fresh()->status);

        $this->post(route('bestellungen.bezahlt', $bestellung))->assertSessionHasErrors('status');

        $this->post(route('bestellungen.gedruckt', $bestellung))->assertSessionHasNoErrors();
        $this->assertSame('gedruckt', $bestellung->fresh()->status);
        $this->get(route('bestellungen.index'))->assertSee('Gedruckt');
    }

    public function test_cancelled_orders_cannot_change_status(): void
    {
        $bestellung = Bestellung::factory()->create(['storniert_am' => now()]);

        $this->actingAs($this->administrator())->post(route('bestellungen.bezahlt', $bestellung))->assertSessionHasErrors('status');
        $this->assertSame('unbezahlt', $bestellung->fresh()->status);
        $this->get(route('bestellungen.index'))->assertSee('Storniert');
    }

    public function test_only_administrator_and_cashier_manage_orders(): void
    {
        $bestellung = Bestellung::factory()->create();
        $mitglied = Mitglied::factory()->create();

        foreach ([$this->vorstand(), User::factory()->create()] as $benutzer) {
            $this->actingAs($benutzer)->post(route('bestellungen.bezahlt', $bestellung))->assertForbidden();
            $this->post(route('bestellungen.gedruckt', $bestellung))->assertForbidden();
            $this->get(route('bestellungen.mitglieder', $bestellung))->assertForbidden();
            $this->post(route('bestellungen.mitglieder.store', $bestellung), ['mitglied_id' => $mitglied->id])->assertForbidden();
            $this->get(route('bestellungen.index'))->assertOk()->assertDontSee('Mitglieder hinzufügen')->assertDontSee('Als bezahlt markieren');
        }

        $this->assertSame('unbezahlt', $bestellung->fresh()->status);
        $this->assertSame(0, BestellungMitglied::count());
    }

    public function test_members_can_be_added_to_an_unpaid_order_and_are_listed(): void
    {
        $bestellung = Bestellung::factory()->create();
        $mitglied = Mitglied::factory()->create(['name' => 'Beispielmann', 'vorname' => 'Erika']);

        $this->actingAs($this->kassierer())->post(route('bestellungen.mitglieder.store', $bestellung), ['mitglied_id' => $mitglied->id])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('bestellungen.mitglieder.store', $bestellung), ['mitglied_id' => $mitglied->id]);

        $this->assertSame(1, $bestellung->mitglieder()->count());
        $this->get(route('bestellungen.index'))->assertSee('Mitglieder:')->assertSee('Beispielmann');
        $this->get(route('bestellungen.mitglieder', $bestellung))->assertOk()->assertSee('Beispielmann');
    }

    public function test_members_can_be_searched_and_only_active_unassigned_ones_are_offered(): void
    {
        $bestellung = Bestellung::factory()->create();
        Mitglied::factory()->create(['name' => 'Suchtreffer', 'vorname' => 'Aktiv', 'austritt' => null]);
        Mitglied::factory()->create(['name' => 'Suchtreffer', 'vorname' => 'Ausgetreten', 'austritt' => now()->subYear()]);
        $schonDa = Mitglied::factory()->create(['name' => 'Suchtreffer', 'vorname' => 'Schonda', 'austritt' => null]);
        BestellungMitglied::create(['bestellung_id' => $bestellung->id, 'mitglied_id' => $schonDa->id]);

        $html = $this->actingAs($this->administrator())->get(route('bestellungen.mitglieder', [$bestellung, 'q' => 'Suchtreffer']))->assertOk()->getContent();

        $this->assertStringContainsString('Aktiv', $html);
        $this->assertStringNotContainsString('Ausgetreten', $html);
        $this->assertSame(1, substr_count($html, 'name="mitglied_id"'));
        $this->get(route('bestellungen.mitglieder', $bestellung))->assertSee('Suchbegriff eingeben');
    }

    public function test_members_can_be_removed_again(): void
    {
        $bestellung = Bestellung::factory()->create();
        $mitglied = Mitglied::factory()->create();
        BestellungMitglied::create(['bestellung_id' => $bestellung->id, 'mitglied_id' => $mitglied->id]);

        $this->actingAs($this->administrator())->delete(route('bestellungen.mitglieder.destroy', [$bestellung, $mitglied->id]))->assertRedirect();

        $this->assertSame(0, $bestellung->mitglieder()->count());
    }

    public function test_members_cannot_be_changed_once_the_order_is_paid_or_cancelled(): void
    {
        $mitglied = Mitglied::factory()->create();
        $bezahlt = Bestellung::factory()->create(['status' => Bestellung::BEZAHLT]);
        $storniert = Bestellung::factory()->create(['storniert_am' => now()]);
        $zugeordnet = BestellungMitglied::create(['bestellung_id' => $bezahlt->id, 'mitglied_id' => $mitglied->id]);

        foreach ([$bezahlt, $storniert] as $bestellung) {
            $this->actingAs($this->administrator())->get(route('bestellungen.mitglieder', $bestellung))->assertRedirect(route('bestellungen.index'));
            $this->post(route('bestellungen.mitglieder.store', $bestellung), ['mitglied_id' => $mitglied->id])->assertSessionHasErrors('mitglieder');
            $this->delete(route('bestellungen.mitglieder.destroy', [$bestellung, $mitglied->id]))->assertSessionHasErrors('mitglieder');
        }

        $this->assertModelExists($zugeordnet);
        $this->assertSame(0, $storniert->mitglieder()->count());
        $this->get(route('bestellungen.index'))->assertDontSee('Mitglieder hinzufügen');
    }

    public function test_an_unknown_member_is_rejected(): void
    {
        $bestellung = Bestellung::factory()->create();

        $this->actingAs($this->administrator())->post(route('bestellungen.mitglieder.store', $bestellung), ['mitglied_id' => 99999])
            ->assertSessionHasErrors('mitglied_id');
    }

    public function test_the_add_members_action_follows_the_cancel_button(): void
    {
        Bestellung::factory()->create();

        $html = $this->actingAs($this->administrator())->get(route('bestellungen.index'))->assertOk()->getContent();

        $this->assertGreaterThan(strpos($html, 'Stornieren</button>'), strpos($html, 'Mitglieder hinzufügen'));
    }
}
