<?php

namespace Tests\Feature;

use App\Enums\Datentyp;
use App\Models\User;
use App\Models\Zusatzfeld;
use App\Models\ZusatzfeldWert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ZusatzfeldTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_administrators_get_403(): void
    {
        $this->actingAs(User::factory()->create())->get(route('verwaltung.zusatzfelder.index'))->assertForbidden();
    }

    public function test_field_can_be_created_updated_and_deleted(): void
    {
        $this->actingAs($this->administrator())
            ->post(route('verwaltung.zusatzfelder.store'), ['label' => 'Senator', 'name' => 'senator', 'datentyp' => Datentyp::JANEIN])
            ->assertRedirect(route('verwaltung.zusatzfelder.index'));
        $feld = Zusatzfeld::where('name', 'senator')->firstOrFail();

        $this->put(route('verwaltung.zusatzfelder.update', $feld), ['label' => 'Senator/in', 'name' => 'senator', 'datentyp' => Datentyp::JANEIN])
            ->assertRedirect(route('verwaltung.zusatzfelder.index'));
        $this->assertSame('Senator/in', $feld->fresh()->label);

        $this->delete(route('verwaltung.zusatzfelder.destroy', $feld))->assertRedirect(route('verwaltung.zusatzfelder.index'));
        $this->assertModelMissing($feld);
    }

    public function test_name_must_be_unique_and_technical(): void
    {
        Zusatzfeld::factory()->create(['name' => 'uniform']);

        $this->actingAs($this->administrator())
            ->post(route('verwaltung.zusatzfelder.store'), ['label' => 'Uniform', 'name' => 'uniform', 'datentyp' => 1])
            ->assertSessionHasErrors('name');

        $this->post(route('verwaltung.zusatzfelder.store'), ['label' => 'x', 'name' => 'mit leerzeichen', 'datentyp' => 1])
            ->assertSessionHasErrors('name');
    }

    public function test_data_type_cannot_change_while_values_exist(): void
    {
        $feld = Zusatzfeld::factory()->datentyp(Datentyp::GANZZAHL)->create();
        ZusatzfeldWert::factory()->create(['zusatzfeld_id' => $feld->id, 'feld' => null, 'feldganzzahl' => 3]);

        $this->actingAs($this->administrator())
            ->put(route('verwaltung.zusatzfelder.update', $feld), ['label' => $feld->label, 'name' => $feld->name, 'datentyp' => Datentyp::DATUM])
            ->assertSessionHasErrors('datentyp');

        $this->assertSame(Datentyp::GANZZAHL, $feld->fresh()->datentyp);
    }

    public function test_deleting_a_field_removes_its_values(): void
    {
        $wert = ZusatzfeldWert::factory()->create();

        $this->actingAs($this->administrator())->delete(route('verwaltung.zusatzfelder.destroy', $wert->zusatzfeld_id));

        $this->assertModelMissing($wert);
    }
}
