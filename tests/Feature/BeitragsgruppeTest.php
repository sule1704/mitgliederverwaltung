<?php

namespace Tests\Feature;

use App\Models\Beitragsgruppe;
use App\Models\Mitglied;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeitragsgruppeTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_administrators_get_403(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('verwaltung.beitragsgruppen.index'))
            ->assertForbidden();
    }

    public function test_menu_entry_is_under_verwaltung_only(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSee('Beitragsgruppen');
        $this->actingAs($this->administrator())->get(route('home'))->assertSee('Beitragsgruppen');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('verwaltung.beitragsgruppen.index'))->assertRedirect(route('login'));
    }

    public function test_group_can_be_created_updated_and_deleted(): void
    {
        $this->actingAs($this->administrator())
            ->post(route('verwaltung.beitragsgruppen.store'), ['bezeichnung' => 'normal', 'betrag' => '21,5', 'beitragsart' => 0])
            ->assertSessionHasErrors('betrag');

        $this->post(route('verwaltung.beitragsgruppen.store'), ['bezeichnung' => 'normal', 'betrag' => '21.50', 'beitragsart' => 0])
            ->assertRedirect(route('verwaltung.beitragsgruppen.index'));

        $gruppe = Beitragsgruppe::where('bezeichnung', 'normal')->firstOrFail();
        $this->assertSame('21.50', $gruppe->betrag);

        $this->put(route('verwaltung.beitragsgruppen.update', $gruppe), ['bezeichnung' => 'ermäßigt', 'betrag' => '10', 'beitragsart' => 2])
            ->assertRedirect(route('verwaltung.beitragsgruppen.index'));
        $this->assertSame('ermäßigt', $gruppe->fresh()->bezeichnung);

        $this->delete(route('verwaltung.beitragsgruppen.destroy', $gruppe))->assertRedirect(route('verwaltung.beitragsgruppen.index'));
        $this->assertModelMissing($gruppe);
    }

    public function test_group_with_members_cannot_be_deleted(): void
    {
        $gruppe = Beitragsgruppe::factory()->create();
        Mitglied::factory()->create(['beitragsgruppe_id' => $gruppe->id]);

        $this->actingAs($this->administrator())
            ->delete(route('verwaltung.beitragsgruppen.destroy', $gruppe))
            ->assertSessionHasErrors('delete');

        $this->assertModelExists($gruppe);
    }

    public function test_index_lists_groups_with_member_count(): void
    {
        $gruppe = Beitragsgruppe::factory()->create(['bezeichnung' => 'Kinder']);
        Mitglied::factory()->count(2)->create(['beitragsgruppe_id' => $gruppe->id]);

        $this->actingAs($this->administrator())
            ->get(route('verwaltung.beitragsgruppen.index'))
            ->assertOk()
            ->assertSee('Kinder');
    }
}
