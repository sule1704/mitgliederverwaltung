<?php

namespace Tests\Feature;

use App\Models\Bestellposition;
use App\Models\Bestellung;
use App\Models\BestellungMitglied;
use App\Models\Mitglied;
use App\Models\Prunksitzung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BestellungMitgliederJahrTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Bestellung mit einer Position für eine Prunksitzung im angegebenen Jahr.
     *
     * @param  array<string, mixed>  $attribute
     */
    private function bestellung(int $jahr, array $attribute = []): Bestellung
    {
        $prunksitzung = Prunksitzung::where('datum', 'like', $jahr.'-%')->first()
            ?? Prunksitzung::factory()->create(['name' => "Prunksitzung {$jahr}", 'datum' => "{$jahr}-02-10"]);
        $bestellung = Bestellung::factory()->create($attribute);
        Bestellposition::factory()->create([
            'bestellung_id' => $bestellung->id,
            'prunksitzung_id' => $prunksitzung->id,
            'veranstaltung' => $prunksitzung->name,
        ]);

        return $bestellung;
    }

    private function eintragen(Bestellung $bestellung, Mitglied $mitglied): void
    {
        BestellungMitglied::create(['bestellung_id' => $bestellung->id, 'mitglied_id' => $mitglied->id]);
    }

    public function test_the_order_year_is_the_year_of_its_event(): void
    {
        $this->assertSame([2027], $this->bestellung(2027)->load('positionen.prunksitzung')->jahre());
    }

    public function test_a_member_can_only_be_in_one_order_per_event_year(): void
    {
        $mitglied = Mitglied::factory()->create(['name' => 'Beispielmann', 'vorname' => 'Erika']);
        $erste = $this->bestellung(2027);
        $zweite = $this->bestellung(2027);
        $this->eintragen($erste, $mitglied);

        $this->actingAs($this->kassierer())
            ->post(route('bestellungen.mitglieder.store', $zweite), ['mitglied_id' => $mitglied->id])
            ->assertSessionHasErrors('mitglied_id');

        $this->assertSame(0, $zweite->mitglieder()->count());
        $this->assertStringContainsString("Bestellung Nr. {$erste->id}", session('errors')->first('mitglied_id'));
        $this->assertStringContainsString('2027', session('errors')->first('mitglied_id'));
    }

    public function test_the_same_member_may_be_in_orders_of_different_years(): void
    {
        $mitglied = Mitglied::factory()->create();
        $this->eintragen($this->bestellung(2027), $mitglied);
        $anderes = $this->bestellung(2028);

        $this->actingAs($this->kassierer())
            ->post(route('bestellungen.mitglieder.store', $anderes), ['mitglied_id' => $mitglied->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $anderes->mitglieder()->count());
    }

    public function test_a_cancelled_order_does_not_block_the_member(): void
    {
        $mitglied = Mitglied::factory()->create();
        $this->eintragen($this->bestellung(2027, ['storniert_am' => now()]), $mitglied);
        $neue = $this->bestellung(2027);

        $this->actingAs($this->kassierer())
            ->post(route('bestellungen.mitglieder.store', $neue), ['mitglied_id' => $mitglied->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $neue->mitglieder()->count());
    }

    public function test_adding_the_same_member_twice_to_the_same_order_is_harmless(): void
    {
        $mitglied = Mitglied::factory()->create();
        $bestellung = $this->bestellung(2027);

        $this->actingAs($this->kassierer());
        $this->post(route('bestellungen.mitglieder.store', $bestellung), ['mitglied_id' => $mitglied->id])->assertSessionHasNoErrors();
        $this->post(route('bestellungen.mitglieder.store', $bestellung), ['mitglied_id' => $mitglied->id])->assertSessionHasNoErrors();

        $this->assertSame(1, $bestellung->mitglieder()->count());
    }

    public function test_the_search_shows_but_does_not_offer_members_already_booked_in_that_year(): void
    {
        $mitglied = Mitglied::factory()->create(['name' => 'Suchtreffer']);
        $erste = $this->bestellung(2027);
        $zweite = $this->bestellung(2027);
        $this->eintragen($erste, $mitglied);

        $this->actingAs($this->kassierer())
            ->get(route('bestellungen.mitglieder', [$zweite, 'q' => 'Suchtreffer']))
            ->assertOk()
            ->assertSee("2027 schon in Bestellung Nr. {$erste->id}")
            ->assertDontSee('name="mitglied_id"', false);
    }

    public function test_the_member_list_shows_members_of_active_orders_filtered_by_year(): void
    {
        $a = Mitglied::factory()->create(['name' => 'Aachener', 'vorname' => 'Anna']);
        $b = Mitglied::factory()->create(['name' => 'Berliner', 'vorname' => 'Bernd']);
        $c = Mitglied::factory()->create(['name' => 'Cellarius', 'vorname' => 'Carla']);
        $this->eintragen($this->bestellung(2027), $a);
        $this->eintragen($this->bestellung(2028, ['status' => Bestellung::BEZAHLT]), $b);
        $this->eintragen($this->bestellung(2027, ['storniert_am' => now()]), $c);

        $this->actingAs($this->vorstand());

        $this->get(route('bestellungen.mitgliederliste'))->assertOk()
            ->assertSee('Berliner')->assertDontSee('Aachener')->assertDontSee('Cellarius');
        $this->get(route('bestellungen.mitgliederliste', ['jahr' => 2027]))
            ->assertSee('Aachener')->assertDontSee('Berliner')->assertDontSee('Cellarius');

        $html = $this->get(route('bestellungen.mitgliederliste', ['jahr' => 'alle']))->assertSee('Aachener')->assertSee('Berliner')->getContent();
        $this->assertLessThan(strpos($html, 'Berliner'), strpos($html, 'Aachener'));
        $this->assertStringContainsString('<option value="2028"', $html);
        $this->assertStringContainsString('<option value="2027"', $html);
        $this->assertStringContainsString('Bezahlt', $html);
    }

    public function test_the_member_list_is_reachable_from_the_order_list_and_requires_login(): void
    {
        $this->get(route('bestellungen.mitgliederliste'))->assertRedirect(route('login'));

        $this->actingAs($this->administrator())->get(route('bestellungen.index'))
            ->assertSee('Mitglieder in Bestellungen')
            ->assertSee(route('bestellungen.mitgliederliste'), false);
        $this->get(route('bestellungen.mitgliederliste'))->assertOk()->assertSee('Keine Mitglieder in Bestellungen');
    }
}
