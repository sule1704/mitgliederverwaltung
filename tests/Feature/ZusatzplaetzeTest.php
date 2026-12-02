<?php

namespace Tests\Feature;

use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Models\User;
use App\Support\Zusatzplaetze;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ZusatzplaetzeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tisch 1 mit den Plätzen 1-18 plus die vier Zusatzplätze (1A, 2A, 17A, 18A), alle aus.
     */
    private function planMitZusatzplaetzen(?Prunksitzung $p = null): Prunksitzung
    {
        $p ??= Prunksitzung::factory()->create();
        $regulaer = [];
        for ($platz = 1; $platz <= 18; $platz++) {
            $regulaer[] = ['tisch' => 1, 'platz' => $platz];
            Sitzplatz::factory()->create(['prunksitzung_id' => $p->id, 'tisch' => 1, 'platz' => $platz]);
        }
        foreach (Zusatzplaetze::fuer($regulaer) as $z) {
            Sitzplatz::factory()->create($z + ['prunksitzung_id' => $p->id, 'status' => Sitzplatz::AUS, 'kategorie' => null]);
        }

        return $p;
    }

    private function zusatz(Prunksitzung $p, string $bezeichnung): Sitzplatz
    {
        $platz = (int) $bezeichnung;

        return $p->sitzplaetze()->where('zusatz', '!=', '')->where('platz', $platz)->firstOrFail();
    }

    /**
     * @param  array<int, Sitzplatz>  $sitze
     */
    private function setzen(Prunksitzung $p, array $sitze, string $status): TestResponse
    {
        return $this->actingAs(User::factory()->create())
            ->from(route('prunksitzungen.show', $p))
            ->post(route('prunksitzungen.stuhlplan.status', $p), ['plaetze' => array_map(fn ($s) => $s->id, $sitze), 'status' => $status]);
    }

    public function test_extra_seats_are_calculated_per_side_at_both_ends(): void
    {
        $plaetze = array_map(fn ($p) => ['tisch' => 1, 'platz' => $p], range(1, 18));

        $zusatz = collect(Zusatzplaetze::fuer($plaetze))->map(fn ($z) => $z['platz'].'A:'.$z['zusatz'])->sort()->values()->all();

        $this->assertSame(['17A:hinten', '18A:hinten', '1A:vorne', '2A:vorne'], $zusatz);
    }

    public function test_tables_with_only_one_side_get_extra_seats_only_there(): void
    {
        $zusatz = Zusatzplaetze::fuer([['tisch' => 2, 'platz' => 1], ['tisch' => 2, 'platz' => 3]]);

        $this->assertCount(2, $zusatz);
        $this->assertSame([1, 3], array_column($zusatz, 'platz'));
    }

    public function test_import_creates_switched_off_extra_seats_for_every_table(): void
    {
        $p = Prunksitzung::factory()->create();
        $path = sys_get_temp_dir().'/plan-'.uniqid().'.xlsx';
        $this->buildXlsx($path, [['Platz'], ['Tisch 1, Platz 1'], ['Tisch 1, Platz 2'], ['Tisch 2, Platz 21'], ['Tisch 2, Platz 22']]);

        $this->actingAs(User::factory()->create())
            ->post(route('prunksitzungen.stuhlplan.import', $p), ['datei' => new UploadedFile($path, 'plan.xlsx', null, null, true)])
            ->assertSessionHas('status', 'Stuhlplan importiert: 4 Plätze.');
        unlink($path);

        $this->assertSame(4, $p->sitzplaetze()->where('zusatz', '')->count());
        $this->assertSame(8, $p->sitzplaetze()->where('zusatz', '!=', '')->count());
        $this->assertSame(8, $p->sitzplaetze()->where('status', Sitzplatz::AUS)->count());
    }

    public function test_extra_seats_are_shown_red_and_labelled(): void
    {
        $p = $this->planMitZusatzplaetzen();

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.show', $p))
            ->assertOk()
            ->assertSee('class="sitz aus zusatz"', false)
            ->assertSee('Platz 1A', false)
            ->assertSee('Platz 18A', false)
            ->assertSee('18 Plätze')
            ->assertSee('Zusatzplatz aus (4 von 4)');
    }

    public function test_extra_seat_can_be_switched_on_and_counts_as_a_seat(): void
    {
        $p = $this->planMitZusatzplaetzen();

        $this->setzen($p, [$this->zusatz($p, '1A')], 'frei')->assertSessionHasNoErrors();

        $this->assertSame('frei', $this->zusatz($p, '1A')->status);
        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.show', $p))
            ->assertSee('19 Plätze')
            ->assertSee('Zusatzplatz aus (3 von 4)');
    }

    public function test_one_extra_seat_per_side_is_allowed_on_opposite_sides(): void
    {
        $p = $this->planMitZusatzplaetzen();

        // 1A (links vorne) und 18A (rechts hinten) gleichzeitig: erlaubt
        $this->setzen($p, [$this->zusatz($p, '1A'), $this->zusatz($p, '18A')], 'frei')->assertSessionHasNoErrors();

        $this->assertSame(2, $p->sitzplaetze()->where('zusatz', '!=', '')->where('status', 'frei')->count());

        // 1A (links) und 2A (rechts) am selben Tischende: ebenfalls erlaubt
        $q = $this->planMitZusatzplaetzen();
        $this->setzen($q, [$this->zusatz($q, '1A'), $this->zusatz($q, '2A')], 'frei')->assertSessionHasNoErrors();
        $this->assertSame(2, $q->sitzplaetze()->where('zusatz', '!=', '')->where('status', 'frei')->count());
    }

    public function test_the_second_extra_seat_on_the_right_side_is_rejected_too(): void
    {
        $p = $this->planMitZusatzplaetzen();
        $this->setzen($p, [$this->zusatz($p, '18A')], 'frei')->assertSessionHasNoErrors();

        $this->setzen($p, [$this->zusatz($p, '2A')], 'frei')->assertSessionHasErrors('plaetze');

        $this->assertSame(Sitzplatz::AUS, $this->zusatz($p, '2A')->status);
    }

    public function test_two_extra_seats_on_the_same_side_are_rejected_when_selected_together(): void
    {
        $p = $this->planMitZusatzplaetzen();

        $this->setzen($p, [$this->zusatz($p, '1A'), $this->zusatz($p, '17A')], 'frei')
            ->assertSessionHasErrors('plaetze');

        $this->assertSame(0, $p->sitzplaetze()->where('zusatz', '!=', '')->where('status', 'frei')->count());
    }

    public function test_second_extra_seat_on_a_side_is_rejected_when_the_other_is_already_on(): void
    {
        $p = $this->planMitZusatzplaetzen();
        $this->setzen($p, [$this->zusatz($p, '1A')], 'frei')->assertSessionHasNoErrors();

        $this->setzen($p, [$this->zusatz($p, '17A')], 'frei')
            ->assertSessionHasErrors('plaetze');
        $this->setzen($p, [$this->zusatz($p, '17A')], 'reserviert')
            ->assertSessionHasErrors('plaetze');

        $this->assertSame(Sitzplatz::AUS, $this->zusatz($p, '17A')->status);
        $this->assertSame('frei', $this->zusatz($p, '1A')->status);
    }

    public function test_the_other_extra_seat_can_be_used_after_switching_the_first_off(): void
    {
        $p = $this->planMitZusatzplaetzen();
        $this->setzen($p, [$this->zusatz($p, '1A')], 'frei');
        $this->setzen($p, [$this->zusatz($p, '1A')], 'aus')->assertSessionHasNoErrors();

        $this->setzen($p, [$this->zusatz($p, '17A')], 'frei')->assertSessionHasNoErrors();

        $this->assertSame('frei', $this->zusatz($p, '17A')->status);
        $this->assertSame(Sitzplatz::AUS, $this->zusatz($p, '1A')->status);
    }

    public function test_an_extra_seat_that_is_already_on_can_change_its_status(): void
    {
        $p = $this->planMitZusatzplaetzen();
        $this->setzen($p, [$this->zusatz($p, '1A')], 'frei');

        $this->setzen($p, [$this->zusatz($p, '1A')], 'verkauft')->assertSessionHasNoErrors();

        $this->assertSame('verkauft', $this->zusatz($p, '1A')->status);
    }

    public function test_regular_seats_cannot_be_switched_off(): void
    {
        $p = $this->planMitZusatzplaetzen();
        $regulaer = $p->sitzplaetze()->where('zusatz', '')->where('platz', 5)->firstOrFail();

        $this->setzen($p, [$regulaer, $this->zusatz($p, '1A')], 'aus')->assertSessionHasErrors('plaetze');

        $this->assertSame('frei', $regulaer->fresh()->status);
    }

    public function test_regular_seats_can_still_be_reserved(): void
    {
        $p = $this->planMitZusatzplaetzen();
        $regulaer = $p->sitzplaetze()->where('zusatz', '')->where('platz', 5)->firstOrFail();

        $this->setzen($p, [$regulaer], 'reserviert')->assertSessionHasNoErrors();

        $this->assertSame('reserviert', $regulaer->fresh()->status);
    }

    public function test_reimport_resets_the_extra_seats(): void
    {
        $p = $this->planMitZusatzplaetzen();
        $this->setzen($p, [$this->zusatz($p, '1A')], 'frei');
        $path = sys_get_temp_dir().'/plan-'.uniqid().'.xlsx';
        $this->buildXlsx($path, [['Platz'], ['Tisch 1, Platz 1'], ['Tisch 1, Platz 2']]);

        $this->actingAs(User::factory()->create())
            ->post(route('prunksitzungen.stuhlplan.import', $p), ['datei' => new UploadedFile($path, 'plan.xlsx', null, null, true)]);
        unlink($path);

        $this->assertSame(0, $p->sitzplaetze()->where('zusatz', '!=', '')->where('status', '!=', Sitzplatz::AUS)->count());
    }

    public function test_index_counts_regular_and_switched_on_seats_only(): void
    {
        $p = $this->planMitGezaehltenPlaetzen();

        $this->actingAs(User::factory()->create())
            ->get(route('prunksitzungen.index'))
            ->assertSee('<td>18</td>', false);

        $this->setzen($p, [$this->zusatz($p, '1A')], 'frei');
        $this->get(route('prunksitzungen.index'))->assertSee('<td>19</td>', false);
    }

    private function planMitGezaehltenPlaetzen(): Prunksitzung
    {
        return $this->planMitZusatzplaetzen();
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function buildXlsx(string $path, array $rows): void
    {
        $strings = [];
        $sheet = '';
        foreach ($rows as $r => $row) {
            $sheet .= '<row r="'.($r + 1).'">';
            foreach ($row as $c => $value) {
                $strings[] = $value;
                $sheet .= '<c r="'.chr(65 + $c).($r + 1).'" t="s"><v>'.(count($strings) - 1).'</v></c>';
            }
            $sheet .= '</row>';
        }
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheet.'</sheetData></worksheet>');
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'.implode('', array_map(fn ($s) => '<si><t>'.htmlspecialchars($s).'</t></si>', $strings)).'</sst>');
        $zip->close();
    }
}
