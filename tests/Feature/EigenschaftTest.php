<?php

namespace Tests\Feature;

use App\Models\Eigenschaft;
use App\Models\Eigenschaftgruppe;
use App\Models\Mitglied;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EigenschaftTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_administrators_get_403(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('verwaltung.eigenschaftgruppen.index'))
            ->assertForbidden();
    }

    public function test_group_and_property_can_be_created_updated_and_deleted(): void
    {
        $this->actingAs($this->administrator())
            ->post(route('verwaltung.eigenschaftgruppen.store'), ['bezeichnung' => 'Tanzsport', 'max1' => 1])
            ->assertRedirect(route('verwaltung.eigenschaftgruppen.index'));
        $gruppe = Eigenschaftgruppe::where('bezeichnung', 'Tanzsport')->firstOrFail();
        $this->assertTrue($gruppe->max1);
        $this->assertFalse($gruppe->pflicht);

        $this->post(route('verwaltung.eigenschaften.store'), ['eigenschaftgruppe_id' => $gruppe->id, 'bezeichnung' => 'Schautanz'])
            ->assertRedirect(route('verwaltung.eigenschaftgruppen.index'));
        $eigenschaft = Eigenschaft::where('bezeichnung', 'Schautanz')->firstOrFail();

        $this->put(route('verwaltung.eigenschaften.update', $eigenschaft), ['eigenschaftgruppe_id' => $gruppe->id, 'bezeichnung' => 'Showtanz'])
            ->assertRedirect(route('verwaltung.eigenschaftgruppen.index'));
        $this->assertSame('Showtanz', $eigenschaft->fresh()->bezeichnung);

        $this->delete(route('verwaltung.eigenschaftgruppen.destroy', $gruppe))->assertSessionHasErrors('delete');
        $this->delete(route('verwaltung.eigenschaften.destroy', $eigenschaft))->assertRedirect();
        $this->delete(route('verwaltung.eigenschaftgruppen.destroy', $gruppe))->assertRedirect();
        $this->assertModelMissing($gruppe);
    }

    public function test_deleting_a_property_removes_it_from_members(): void
    {
        $eigenschaft = Eigenschaft::factory()->create();
        $mitglied = Mitglied::factory()->create();
        $mitglied->eigenschaften()->attach($eigenschaft);

        $this->actingAs($this->administrator())->delete(route('verwaltung.eigenschaften.destroy', $eigenschaft));

        $this->assertCount(0, $mitglied->fresh()->eigenschaften);
    }

    public function test_property_names_are_unique_within_a_group(): void
    {
        $eigenschaft = Eigenschaft::factory()->create(['bezeichnung' => 'Vorstand']);

        $this->actingAs($this->administrator())
            ->post(route('verwaltung.eigenschaften.store'), ['eigenschaftgruppe_id' => $eigenschaft->eigenschaftgruppe_id, 'bezeichnung' => 'Vorstand'])
            ->assertSessionHasErrors('bezeichnung');
    }

    public function test_index_lists_groups_with_member_counts(): void
    {
        $eigenschaft = Eigenschaft::factory()->create(['bezeichnung' => 'Elferrat']);
        $eigenschaft->mitglieder()->attach(Mitglied::factory()->count(2)->create());

        $this->actingAs($this->administrator())
            ->get(route('verwaltung.eigenschaftgruppen.index'))
            ->assertOk()
            ->assertSee('Elferrat');
    }
}
