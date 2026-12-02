<?php

namespace Tests\Feature;

use App\Enums\Datentyp;
use App\Models\Eigenschaft;
use App\Models\Eigenschaftgruppe;
use App\Models\Mitglied;
use App\Models\User;
use App\Models\Zusatzfeld;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitgliedErweiterungenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function data(Mitglied $mitglied, array $extra = []): array
    {
        return array_merge([
            'adresstyp_id' => $mitglied->adresstyp_id,
            'personenart' => 'n',
            'name' => $mitglied->name,
            'strasse' => $mitglied->strasse,
            'plz' => $mitglied->plz,
            'ort' => $mitglied->ort,
        ], $extra);
    }

    public function test_properties_are_saved_and_replaced(): void
    {
        $mitglied = Mitglied::factory()->create();
        [$a, $b] = Eigenschaft::factory()->count(2)->create();
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('mitglieder.update', $mitglied), $this->data($mitglied, ['eigenschaften' => [$a->id, $b->id]]))->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $mitglied->eigenschaften()->pluck('eigenschaften.id')->all());

        $this->put(route('mitglieder.update', $mitglied), $this->data($mitglied, ['eigenschaften' => [$b->id]]));
        $this->assertSame([$b->id], $mitglied->eigenschaften()->pluck('eigenschaften.id')->all());

        $this->put(route('mitglieder.update', $mitglied), $this->data($mitglied));
        $this->assertCount(0, $mitglied->eigenschaften);
    }

    public function test_group_rules_are_enforced(): void
    {
        $gruppe = Eigenschaftgruppe::factory()->create(['pflicht' => true, 'max1' => true]);
        [$a, $b] = Eigenschaft::factory()->count(2)->create(['eigenschaftgruppe_id' => $gruppe->id]);
        $mitglied = Mitglied::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('mitglieder.update', $mitglied), $this->data($mitglied))->assertSessionHasErrors('eigenschaften');
        $this->put(route('mitglieder.update', $mitglied), $this->data($mitglied, ['eigenschaften' => [$a->id, $b->id]]))->assertSessionHasErrors('eigenschaften');
        $this->put(route('mitglieder.update', $mitglied), $this->data($mitglied, ['eigenschaften' => [$a->id]]))->assertSessionHasNoErrors();
    }

    public function test_additional_fields_are_saved_per_type(): void
    {
        $text = Zusatzfeld::factory()->create();
        $zahl = Zusatzfeld::factory()->datentyp(Datentyp::GANZZAHL)->create();
        $datum = Zusatzfeld::factory()->datentyp(Datentyp::DATUM)->create();
        $janein = Zusatzfeld::factory()->datentyp(Datentyp::JANEIN)->create();
        $geld = Zusatzfeld::factory()->datentyp(Datentyp::WAEHRUNG)->create();
        $mitglied = Mitglied::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('mitglieder.update', $mitglied), $this->data($mitglied, ['zusatzfelder' => [
                $text->id => 'Größe M',
                $zahl->id => '7',
                $datum->id => '2024-02-11',
                $janein->id => '1',
                $geld->id => '12.50',
            ]]))
            ->assertSessionHasNoErrors();

        $werte = $mitglied->zusatzfeldWerte()->get()->keyBy('zusatzfeld_id');
        $this->assertSame('Größe M', $werte[$text->id]->feld);
        $this->assertSame(7, (int) $werte[$zahl->id]->feldganzzahl);
        $this->assertSame('2024-02-11', $werte[$datum->id]->felddatum->toDateString());
        $this->assertTrue($werte[$janein->id]->feldjanein);
        $this->assertSame('12.50', $werte[$geld->id]->feldwaehrung);
    }

    public function test_empty_additional_field_removes_the_value(): void
    {
        $feld = Zusatzfeld::factory()->create();
        $mitglied = Mitglied::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('mitglieder.update', $mitglied), $this->data($mitglied, ['zusatzfelder' => [$feld->id => 'x']]));
        $this->assertCount(1, $mitglied->zusatzfeldWerte);

        $this->put(route('mitglieder.update', $mitglied), $this->data($mitglied, ['zusatzfelder' => [$feld->id => '']]));
        $this->assertCount(0, $mitglied->fresh()->zusatzfeldWerte);
    }

    public function test_additional_field_values_are_validated(): void
    {
        $zahl = Zusatzfeld::factory()->datentyp(Datentyp::GANZZAHL)->create();
        $mitglied = Mitglied::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('mitglieder.update', $mitglied), $this->data($mitglied, ['zusatzfelder' => [$zahl->id => 'abc']]))
            ->assertSessionHasErrors("zusatzfelder.{$zahl->id}");
    }

    public function test_edit_page_shows_properties_and_fields(): void
    {
        $eigenschaft = Eigenschaft::factory()->create(['bezeichnung' => 'Büttenredner']);
        $feld = Zusatzfeld::factory()->create(['label' => 'Uniformgröße']);
        $mitglied = Mitglied::factory()->create();
        $mitglied->eigenschaften()->attach($eigenschaft);

        $this->actingAs(User::factory()->create())
            ->get(route('mitglieder.edit', $mitglied))
            ->assertOk()
            ->assertSee('Büttenredner')
            ->assertSee('Uniformgröße');
    }
}
