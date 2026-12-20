<?php

namespace Tests\Feature;

use App\Models\Adresstyp;
use App\Models\Beitragsgruppe;
use App\Models\Mitglied;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitgliedTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'adresstyp_id' => Adresstyp::factory()->create()->id,
            'personenart' => 'n',
            'name' => 'Muster',
            'vorname' => 'Max',
            'strasse' => 'Hauptstraße 1',
            'plz' => '12345',
            'ort' => 'Berlin',
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('mitglieder.index'))->assertRedirect(route('login'));
    }

    public function test_menu_links_to_the_member_pages(): void
    {
        $this->actingAs($this->administrator())
            ->get(route('home'))
            ->assertSee(route('mitglieder.index'), false);
    }

    public function test_list_shows_only_active_members_by_default(): void
    {
        Mitglied::factory()->create(['name' => 'Aktivmann']);
        Mitglied::factory()->ausgetreten()->create(['name' => 'Ehemalig']);

        $this->actingAs($this->administrator())
            ->get(route('mitglieder.index'))
            ->assertSee('Aktivmann')
            ->assertDontSee('Ehemalig');

        $this->get(route('mitglieder.index', ['status' => 'ausgetreten']))
            ->assertSee('Ehemalig')
            ->assertDontSee('Aktivmann');

        $this->get(route('mitglieder.index', ['status' => 'alle']))
            ->assertSee('Aktivmann')
            ->assertSee('Ehemalig');
    }

    public function test_list_can_be_searched(): void
    {
        Mitglied::factory()->create(['name' => 'Schmidt', 'ort' => 'Köln']);
        Mitglied::factory()->create(['name' => 'Meier', 'ort' => 'Bonn']);

        $this->actingAs($this->administrator())
            ->get(route('mitglieder.index', ['q' => 'schmi']))
            ->assertSee('Schmidt')
            ->assertDontSee('Meier');
    }

    public function test_member_can_be_created(): void
    {
        $gruppe = Beitragsgruppe::factory()->create();

        $this->actingAs($this->administrator())
            ->post(route('mitglieder.store'), $this->validData(['beitragsgruppe_id' => $gruppe->id, 'eintritt' => '2024-01-01']))
            ->assertRedirect();

        $mitglied = Mitglied::where('name', 'Muster')->firstOrFail();
        $this->assertSame($gruppe->id, $mitglied->beitragsgruppe_id);
        $this->assertSame(now()->toDateString(), $mitglied->eingabedatum->toDateString());
    }

    public function test_edit_page_renders_with_all_tabs(): void
    {
        $mitglied = Mitglied::factory()->create(['iban' => 'DE89370400440532013000', 'zahlungsweg' => 1, 'zahlungsrhythmus' => 12]);

        $this->actingAs($this->administrator())
            ->get(route('mitglieder.edit', $mitglied))
            ->assertOk()
            ->assertSee('Zahlung')
            ->assertSee('Mitgliedschaft')
            ->assertSee('DE89370400440532013000');
    }

    public function test_member_can_be_updated(): void
    {
        $mitglied = Mitglied::factory()->create();

        $this->actingAs($this->administrator())
            ->put(route('mitglieder.update', $mitglied), $this->validData([
                'adresstyp_id' => $mitglied->adresstyp_id,
                'name' => 'Neuer Name',
                'austritt' => '2025-12-31',
                'eintritt' => '2020-01-01',
            ]))
            ->assertRedirect(route('mitglieder.edit', $mitglied));

        $mitglied->refresh();
        $this->assertSame('Neuer Name', $mitglied->name);
        $this->assertSame('2025-12-31', $mitglied->austritt->toDateString());
        $this->assertNotNull($mitglied->letzte_aenderung);
    }

    public function test_member_can_be_deleted(): void
    {
        $mitglied = Mitglied::factory()->create();

        $this->actingAs($this->administrator())
            ->delete(route('mitglieder.destroy', $mitglied))
            ->assertRedirect(route('mitglieder.index'));

        $this->assertModelMissing($mitglied);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs($this->administrator())
            ->post(route('mitglieder.store'), [])
            ->assertSessionHasErrors(['adresstyp_id', 'name', 'strasse', 'plz', 'ort']);
    }

    public function test_iban_is_checked_and_normalised(): void
    {
        $user = $this->administrator();

        $this->actingAs($user)
            ->post(route('mitglieder.store'), $this->validData(['iban' => 'DE00 1234']))
            ->assertSessionHasErrors('iban');

        $this->actingAs($user)
            ->post(route('mitglieder.store'), $this->validData(['iban' => 'de89 3704 0044 0532 0130 00']))
            ->assertSessionHasNoErrors();

        $this->assertSame('DE89370400440532013000', Mitglied::where('name', 'Muster')->firstOrFail()->iban);
    }

    public function test_direct_debit_requires_an_iban(): void
    {
        $this->actingAs($this->administrator())
            ->post(route('mitglieder.store'), $this->validData(['zahlungsweg' => 1]))
            ->assertSessionHasErrors('iban');
    }

    public function test_exit_cannot_be_before_entry(): void
    {
        $this->actingAs($this->administrator())
            ->post(route('mitglieder.store'), $this->validData(['eintritt' => '2024-05-01', 'austritt' => '2024-01-01']))
            ->assertSessionHasErrors('austritt');
    }

    /**
     * @return array<int, string>
     */
    private function sortedNames(string $query): array
    {
        $response = $this->actingAs($this->administrator())->get(route('mitglieder.index').'?'.$query);

        return $response->viewData('mitglieder')->pluck('name')->all();
    }

    public function test_list_is_sorted_by_name_by_default(): void
    {
        foreach (['Cäsar', 'Anton', 'Berta'] as $name) {
            Mitglied::factory()->create(['name' => $name]);
        }

        $this->assertSame(['Anton', 'Berta', 'Cäsar'], $this->sortedNames(''));
    }

    public function test_list_can_be_sorted_in_both_directions(): void
    {
        Mitglied::factory()->create(['name' => 'Anton', 'ort' => 'Zeven']);
        Mitglied::factory()->create(['name' => 'Berta', 'ort' => 'Aachen']);
        Mitglied::factory()->create(['name' => 'Cäsar', 'ort' => 'Mainz']);

        $this->assertSame(['Berta', 'Cäsar', 'Anton'], $this->sortedNames('sort=ort'));
        $this->assertSame(['Anton', 'Cäsar', 'Berta'], $this->sortedNames('sort=ort&dir=desc'));
        $this->assertSame(['Cäsar', 'Berta', 'Anton'], $this->sortedNames('sort=name&dir=desc'));
    }

    public function test_list_can_be_sorted_by_beitragsgruppe(): void
    {
        $b = Beitragsgruppe::factory()->create(['bezeichnung' => 'B-Gruppe']);
        $a = Beitragsgruppe::factory()->create(['bezeichnung' => 'A-Gruppe']);
        Mitglied::factory()->create(['name' => 'Mit B', 'beitragsgruppe_id' => $b->id]);
        Mitglied::factory()->create(['name' => 'Mit A', 'beitragsgruppe_id' => $a->id]);

        $this->assertSame(['Mit A', 'Mit B'], $this->sortedNames('sort=beitragsgruppe'));
        $this->assertSame(['Mit B', 'Mit A'], $this->sortedNames('sort=beitragsgruppe&dir=desc'));
    }

    public function test_invalid_sort_column_falls_back_to_name(): void
    {
        Mitglied::factory()->create(['name' => 'Zeta']);
        Mitglied::factory()->create(['name' => 'Alpha']);

        $this->assertSame(['Alpha', 'Zeta'], $this->sortedNames('sort=password;drop&dir=sideways'));
    }

    public function test_header_links_keep_filter_and_toggle_direction(): void
    {
        Mitglied::factory()->create();

        $this->actingAs($this->administrator())
            ->get(route('mitglieder.index', ['q' => 'x', 'sort' => 'ort']))
            ->assertSee('sort=ort&amp;dir=desc', false)
            ->assertSee('q=x', false)
            ->assertSee('Ort ▲', false);
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function csvRows(string $query = ''): array
    {
        $response = $this->actingAs($this->administrator())->get(route('mitglieder.export').'?'.$query);
        $response->assertOk()->assertHeader('content-disposition');
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $handle = fopen('php://memory', 'r+');
        fwrite($handle, substr($content, 3));
        rewind($handle);
        $rows = [];
        while (($row = fgetcsv($handle, 0, ';', '"', '')) !== false) {
            $rows[] = $row;
        }

        return $rows;
    }

    public function test_guests_cannot_export(): void
    {
        $this->get(route('mitglieder.export'))->assertRedirect(route('login'));
    }

    public function test_export_contains_header_and_all_matching_members(): void
    {
        Mitglied::factory()->count(60)->create();
        Mitglied::factory()->ausgetreten()->create(['name' => 'Ehemalig']);

        $rows = $this->csvRows();

        $this->assertSame('Nr.', $rows[0][0]);
        $this->assertSame('Vorname', $rows[0][4]);
        $this->assertCount(61, $rows); // Kopfzeile + 60 Aktive, ohne Pagination, ohne Ausgetretene
        $this->assertNotContains('Ehemalig', array_column($rows, 3));
    }

    public function test_export_respects_filter_and_sorting_and_formats_dates(): void
    {
        $gruppe = Beitragsgruppe::factory()->create(['bezeichnung' => 'normal']);
        Mitglied::factory()->create(['name' => 'Beta', 'ort' => 'Köln', 'eintritt' => '2020-03-05', 'beitragsgruppe_id' => $gruppe->id]);
        Mitglied::factory()->create(['name' => 'Alpha', 'ort' => 'Köln']);
        Mitglied::factory()->create(['name' => 'Gamma', 'ort' => 'Bonn']);

        $rows = $this->csvRows('q=K%C3%B6ln&sort=name&dir=desc');

        $this->assertSame(['Beta', 'Alpha'], array_column(array_slice($rows, 1), 3));
        $this->assertSame('05.03.2020', $rows[1][16]);
        $this->assertSame('normal', $rows[1][15]);
    }

    public function test_export_neutralises_spreadsheet_formulas_but_keeps_phone_numbers(): void
    {
        Mitglied::factory()->create([
            'name' => '=HYPERLINK("http://evil")',
            'vorname' => '+cmd|calc',
            'handy' => '+49 30 123-45',
            'telefon_privat' => '-1+2',
        ]);

        $row = $this->csvRows()[1];

        $this->assertSame("'=HYPERLINK(\"http://evil\")", $row[3]);
        $this->assertSame("'+cmd|calc", $row[4]);
        $this->assertSame('+49 30 123-45', $row[13]);
        $this->assertSame("'-1+2", $row[11]);
    }

    public function test_list_page_links_to_the_export_with_current_filter(): void
    {
        Mitglied::factory()->create();

        $this->actingAs($this->administrator())
            ->get(route('mitglieder.index', ['q' => 'x', 'status' => 'alle']))
            ->assertSee('CSV exportieren')
            ->assertSee('mitglieder/export?q=x&amp;status=alle', false);
    }

    public function test_the_board_and_the_cashier_can_see_but_not_change_members(): void
    {
        $mitglied = Mitglied::factory()->create(['name' => 'Beispielmann']);

        foreach ([$this->vorstand(), $this->kassierer()] as $benutzer) {
            $this->actingAs($benutzer)->get(route('mitglieder.index'))
                ->assertOk()
                ->assertSee('Beispielmann')
                ->assertDontSee('Mitglied anlegen')
                ->assertDontSee(route('mitglieder.edit', $mitglied), false);
            $this->get(route('mitglieder.export'))->assertOk();
            $this->get(route('home'))->assertSee('Mitgliederliste')->assertDontSee('Mitglied anlegen');

            $this->get(route('mitglieder.create'))->assertForbidden();
            $this->get(route('mitglieder.edit', $mitglied))->assertForbidden();
            $this->put(route('mitglieder.update', $mitglied), [])->assertForbidden();
            $this->delete(route('mitglieder.destroy', $mitglied))->assertForbidden();
        }

        $this->assertModelExists($mitglied);
    }

    public function test_the_administrator_can_see_and_change_members(): void
    {
        $mitglied = Mitglied::factory()->create();

        $this->actingAs($this->administrator())->get(route('mitglieder.index'))->assertOk()->assertSee('Mitglied anlegen');
        $this->get(route('mitglieder.edit', $mitglied))->assertOk();
    }

    public function test_users_without_a_fitting_role_cannot_access_members(): void
    {
        $mitglied = Mitglied::factory()->create();

        foreach ([User::factory()->create(), $this->gremium()] as $benutzer) {
            $this->actingAs($benutzer)->get(route('mitglieder.index'))->assertForbidden();
            $this->get(route('mitglieder.export'))->assertForbidden();
            $this->get(route('mitglieder.edit', $mitglied))->assertForbidden();
            $this->get(route('home'))->assertDontSee('Mitgliederliste');
        }
    }
}
