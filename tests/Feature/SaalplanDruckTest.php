<?php

namespace Tests\Feature;

use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaalplanDruckTest extends TestCase
{
    use RefreshDatabase;

    private function plan(): Prunksitzung
    {
        $p = Prunksitzung::factory()->create(['name' => '1. Prunksitzung']);
        foreach ([1, 2, 3, 4] as $platz) {
            Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => 1, 'platz' => $platz]);
        }
        Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => 1, 'platz' => 1, 'zusatz' => 'vorne', 'status' => 'frei']);
        Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => 1, 'platz' => 2, 'zusatz' => 'vorne', 'status' => Sitzplatz::AUS]);

        return $p;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('prunksitzungen.saalplan', $this->plan()))->assertRedirect(route('login'));
    }

    public function test_the_list_offers_the_floor_plan_after_the_table_labels(): void
    {
        $p = $this->plan();

        $html = $this->actingAs(User::factory()->create())->get(route('prunksitzungen.index'))->assertOk()->getContent();

        $this->assertGreaterThan(strpos($html, 'Tischetiketten drucken'), strpos($html, 'Saalplan drucken'));
        $this->assertStringContainsString(route('prunksitzungen.saalplan', $p), $html);
        $this->assertStringContainsString('name="a_plaetze"', $html);
    }

    public function test_without_a_seats_only_regular_seats_are_printed(): void
    {
        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.saalplan', $this->plan()))
            ->assertOk()
            ->assertSee('Sitzplatzeinteilung der 1. Prunksitzung')
            ->assertSee('BÜHNE')
            ->assertSee('Tisch 1')
            ->assertDontSee('1A');
    }

    public function test_with_a_seats_only_switched_on_additional_seats_are_printed(): void
    {
        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.saalplan', [$this->plan(), 'a_plaetze' => 1]))
            ->assertOk()
            ->assertSee('1A')
            ->assertDontSee('2A');
    }

    public function test_the_default_paper_format_is_a4_portrait(): void
    {
        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.saalplan', $this->plan()))
            ->assertOk()
            ->assertSee('size: A4 portrait', false)
            ->assertSee('width: 210mm; height: 297mm', false);
    }

    public function test_a3_portrait_scales_the_sheet(): void
    {
        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.saalplan', [$this->plan(), 'format' => 'a3']))
            ->assertOk()
            ->assertSee('size: A3 portrait', false)
            ->assertSee('width: 297mm; height: 420mm', false)
            ->assertSee('Papier DIN A3 hochkant');
    }

    public function test_an_unknown_paper_format_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.saalplan', [$this->plan(), 'format' => 'a5']))
            ->assertSessionHasErrors('format');
    }

    public function test_the_dialog_offers_a4_and_a3(): void
    {
        $this->plan();

        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.index'))
            ->assertSee('name="format" value="a4"', false)
            ->assertSee('name="format" value="a3"', false);
    }
}
