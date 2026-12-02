<?php

namespace Tests\Feature;

use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsSpreadsheets;
use Tests\TestCase;

class StuhlplanImportTest extends TestCase
{
    use BuildsSpreadsheets;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $this->tearDownSpreadsheets();

        parent::tearDown();
    }

    /**
     * @return array<int, array<int, string|int|null>>
     */
    private function eventfrogRows(): array
    {
        return [
            ['1. Prunksitzung 2028 29.1.2028 19:31, Gemeinschaftshalle'],
            [],
            ['ID', 'Ticket-ID', 'Platz', 'Status', 'Kategorie', 'Bestellnummer', 'Vorname', 'Nachname', 'E-Mail'],
            [1, 'T-100', 'Tisch 1, Platz 2', 'frei', 'normal', 'B1', 'Erika', 'Mustermann', 'erika@example.com'],
            [2, 'T-101', 'Tisch 1, Platz 1', 'Verkauft', 'normal', 'B1', 'Erika', 'Mustermann', 'erika@example.com'],
            [3, 'T-102', 'Tisch 12, Platz 237', 'frei', 'ermäßigt', null, null, null, null],
        ];
    }

    private function upload(Prunksitzung $p, string $path, string $name): TestResponse
    {
        return $this->actingAs(User::factory()->create())
            ->post(route('prunksitzungen.stuhlplan.import', $p), ['datei' => new UploadedFile($path, $name, null, null, true)]);
    }

    public function test_xlsx_is_imported(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->upload($p, $this->xlsx($this->eventfrogRows()), 'plan.xlsx')
            ->assertRedirect(route('prunksitzungen.show', $p))
            ->assertSessionHasNoErrors();

        $this->assertSame(3, $p->sitzplaetze()->where('zusatz', '')->count());
        $platz = $p->sitzplaetze()->where('zusatz', '')->where('tisch', 12)->where('platz', 237)->firstOrFail();
        $this->assertSame('normal', $platz->kategorie); // unbekannte Kategorien zählen als normal
        $this->assertSame('T-102', $platz->externe_id);
        $this->assertSame('verkauft', $p->sitzplaetze()->where('zusatz', '')->where('tisch', 1)->where('platz', 1)->value('status'));
    }

    public function test_ods_is_imported(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->upload($p, $this->ods($this->eventfrogRows(), emptyRowsRepeated: 1000), 'plan.ods')
            ->assertSessionHasNoErrors();

        $this->assertSame(3, $p->sitzplaetze()->where('zusatz', '')->count());
    }

    public function test_personal_columns_are_not_stored(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->upload($p, $this->xlsx($this->eventfrogRows()), 'plan.xlsx');

        $stored = json_encode(Sitzplatz::all()->toArray());
        $this->assertStringNotContainsString('Mustermann', $stored);
        $this->assertStringNotContainsString('erika@example.com', $stored);
    }

    public function test_separate_table_and_seat_columns_are_supported(): void
    {
        $p = Prunksitzung::factory()->create();
        $path = $this->xlsx([['Tisch', 'Platz', 'Kategorie'], [3, 45, 'Aktiv'], [3, 46, 'frei']]);

        $this->upload($p, $path, 'plan.xlsx')->assertSessionHasNoErrors();

        $this->assertSame([45, 46], $p->sitzplaetze()->where('zusatz', '')->where('tisch', 3)->orderBy('platz')->pluck('platz')->all());
        $this->assertSame('frei', $p->sitzplaetze()->where('zusatz', '')->first()->status);
        $this->assertSame(['aktiv', 'frei'], $p->sitzplaetze()->where('zusatz', '')->orderBy('platz')->pluck('kategorie')->all());
    }

    public function test_reimport_replaces_the_existing_plan(): void
    {
        $p = Prunksitzung::factory()->create();
        Sitzplatz::factory()->count(5)->create(['prunksitzung_id' => $p->id]);

        $this->upload($p, $this->xlsx($this->eventfrogRows()), 'plan.xlsx');

        $this->assertSame(3, $p->sitzplaetze()->where('zusatz', '')->count());
    }

    public function test_other_sessions_are_not_touched(): void
    {
        $p = Prunksitzung::factory()->create();
        $other = Prunksitzung::factory()->create();
        Sitzplatz::factory()->count(2)->create(['prunksitzung_id' => $other->id]);

        $this->upload($p, $this->xlsx($this->eventfrogRows()), 'plan.xlsx');

        $this->assertSame(2, $other->sitzplaetze()->where('zusatz', '')->count());
    }

    public function test_bad_and_duplicate_rows_are_reported_but_valid_rows_are_imported(): void
    {
        $p = Prunksitzung::factory()->create();
        $path = $this->xlsx([
            ['Platz', 'Status'],
            ['Tisch 1, Platz 1', 'frei'],
            ['Bühne links', 'frei'],
            ['Tisch 1, Platz 1', 'frei'],
        ]);

        $this->upload($p, $path, 'plan.xlsx')
            ->assertRedirect()
            ->assertSessionHas('importFehler', fn (array $fehler) => count($fehler) === 2);

        $this->assertSame(1, $p->sitzplaetze()->where('zusatz', '')->count());
    }

    public function test_file_without_seats_keeps_the_existing_plan(): void
    {
        $p = Prunksitzung::factory()->create();
        Sitzplatz::factory()->count(2)->create(['prunksitzung_id' => $p->id]);

        $this->upload($p, $this->xlsx([['Platz'], ['unbekannt']]), 'plan.xlsx')->assertSessionHasErrors('datei');
        $this->upload($p, $this->xlsx([['Name'], ['x']]), 'plan.xlsx')->assertSessionHasErrors('datei');

        $this->assertSame(2, $p->sitzplaetze()->where('zusatz', '')->count());
    }

    public function test_wrong_file_types_are_rejected(): void
    {
        $p = Prunksitzung::factory()->create();
        $txt = sys_get_temp_dir().'/plan-'.uniqid().'.txt';
        file_put_contents($txt, 'Tisch 1, Platz 1');

        $this->upload($p, $txt, 'plan.txt')->assertSessionHasErrors('datei');

        $fake = sys_get_temp_dir().'/plan-'.uniqid().'.xlsx';
        file_put_contents($fake, 'not a zip');
        $this->upload($p, $fake, 'plan.xlsx')->assertSessionHasErrors('datei');

        unlink($txt);
        unlink($fake);
        $this->assertSame(0, $p->sitzplaetze()->where('zusatz', '')->count());
    }

    public function test_guests_cannot_import(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->post(route('prunksitzungen.stuhlplan.import', $p))->assertRedirect(route('login'));
    }

    public function test_import_errors_are_shown_on_the_list_when_started_from_there(): void
    {
        $p = Prunksitzung::factory()->create(['name' => '1. Prunksitzung']);
        $txt = sys_get_temp_dir().'/plan-'.uniqid().'.txt';
        file_put_contents($txt, 'kein Stuhlplan');

        $this->actingAs(User::factory()->create())
            ->from(route('prunksitzungen.index'))
            ->followingRedirects()
            ->post(route('prunksitzungen.stuhlplan.import', $p), ['datei' => new UploadedFile($txt, 'plan.txt', null, null, true)])
            ->assertOk()
            ->assertSee('Bitte eine .xlsx- oder .ods-Datei wählen.');
        unlink($txt);
    }

    public function test_successful_import_from_the_list_lands_on_the_seating_plan(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->upload($p, $this->xlsx($this->eventfrogRows()), 'plan.xlsx')
            ->assertRedirect(route('prunksitzungen.show', $p));
    }
}
