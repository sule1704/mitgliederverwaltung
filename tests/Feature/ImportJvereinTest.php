<?php

namespace Tests\Feature;

use App\Models\Mitglied;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportJvereinTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/jverein-test-'.uniqid();
        mkdir($this->dir);
        file_put_contents($this->dir.'/adresstyp.csv', "ID;BEZEICHNUNG;BEZEICHNUNG_PLURAL;JVEREIN_ID\n1;Mitglied;Mitglieder;1\n");
        file_put_contents($this->dir.'/beitragsgruppe.csv', "ID;BEZEICHNUNG;BETRAG;BEITRAGSART;NOTIZ\n27;normal;21.0;0;\n");
        file_put_contents(
            $this->dir.'/mitglied.csv',
            "ID;ADRESSTYP_ID;PERSONENART;NAME;VORNAME;STRASSE;PLZ;ORT;BEITRAGSGRUPPE_ID;EINTRITT;AUSTRITT;VERMERK1\n"
            ."5;1;n;Muster;Max;Weg 1;12345;Berlin;27;2020-01-01;;\"Zeile 1\nZeile \"\"2\"\"\"\n"
            ."6;1;;Beispiel;Eva;Weg 2;12345;Berlin;;2019-05-05;2023-12-31;\n"
        );
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*'));
        rmdir($this->dir);

        parent::tearDown();
    }

    public function test_it_imports_the_export_files(): void
    {
        $this->artisan('jverein:import', ['dir' => $this->dir])->assertSuccessful();

        $this->assertSame(2, Mitglied::count());
        $max = Mitglied::findOrFail(5);
        $this->assertSame('Max', $max->vorname);
        $this->assertSame('27', (string) $max->beitragsgruppe_id);
        $this->assertSame("Zeile 1\nZeile \"2\"", $max->vermerk1);
        $this->assertNull($max->austritt);
        $this->assertSame('n', Mitglied::findOrFail(6)->personenart);
        $this->assertSame('2023-12-31', Mitglied::findOrFail(6)->austritt->toDateString());
        $this->assertSame('21.00', $max->beitragsgruppe->betrag);
    }

    public function test_it_refuses_to_import_over_existing_members_without_fresh(): void
    {
        $this->artisan('jverein:import', ['dir' => $this->dir])->assertSuccessful();
        $this->artisan('jverein:import', ['dir' => $this->dir])->assertFailed();
        $this->artisan('jverein:import', ['dir' => $this->dir, '--fresh' => true])->assertSuccessful();

        $this->assertSame(2, Mitglied::count());
    }

    public function test_it_fails_when_files_are_missing(): void
    {
        unlink($this->dir.'/mitglied.csv');

        $this->artisan('jverein:import', ['dir' => $this->dir])->assertFailed();
    }

    public function test_empty_required_text_columns_become_empty_strings(): void
    {
        file_put_contents(
            $this->dir.'/mitglied.csv',
            "ID;ADRESSTYP_ID;NAME;STRASSE;PLZ;ORT\n7;1;Ohne Adresse;;;\n"
        );

        $this->artisan('jverein:import', ['dir' => $this->dir])->assertSuccessful();

        $this->assertSame('', Mitglied::findOrFail(7)->strasse);
    }

    public function test_it_imports_properties_and_additional_fields(): void
    {
        file_put_contents($this->dir.'/eigenschaftgruppe.csv', "ID;BEZEICHNUNG;PFLICHT;MAX1;NAME\n30;Tanzsport;FALSE;TRUE;Tanzsport\n33;Leer;;;\n");
        file_put_contents($this->dir.'/eigenschaft.csv', "ID;EIGENSCHAFTGRUPPE_ID;BEZEICHNUNG;NAME\n3;30;Minigarde;Minigarde\n");
        file_put_contents($this->dir.'/eigenschaften.csv', "MITGLIED_ID;EIGENSCHAFT_ID\n5;3\n5;3\n");
        file_put_contents($this->dir.'/felddefinition.csv', "ID;NAME;LABEL;DATENTYP;LAENGE\n2;aktiv;Aktiv;3;0\n18;wein;Wein;6;0\n");
        file_put_contents(
            $this->dir.'/zusatzfelder.csv',
            "ID;MITGLIED_ID;ZUSATZFELD_ID;FELD;FELDDATUM;FELDGANZZAHL;FELDWAEHRUNG;FELDJANEIN\n"
            ."1;5;2;;;4;;\n2;5;18;;;;;TRUE\n3;6;18;;;;;FALSE\n4;6;2;;;;;\n"
        );

        $this->artisan('jverein:import', ['dir' => $this->dir])->assertSuccessful();

        $this->assertTrue(DB::table('eigenschaftgruppen')->where('id', 30)->value('max1') == 1);
        $this->assertTrue(DB::table('eigenschaftgruppen')->where('id', 33)->value('pflicht') == 0);
        $this->assertSame(1, DB::table('eigenschaft_mitglied')->count());
        $this->assertSame(4, DB::table('zusatzfeld_werte')->count());
        $this->assertSame(4, (int) DB::table('zusatzfeld_werte')->where('id', 1)->value('feldganzzahl'));
        $this->assertTrue(DB::table('zusatzfeld_werte')->where('id', 2)->value('feldjanein') == 1);
        $this->assertTrue(DB::table('zusatzfeld_werte')->where('id', 3)->value('feldjanein') == 0);
        $this->assertNull(DB::table('zusatzfeld_werte')->where('id', 4)->value('feldjanein'));

        $this->artisan('jverein:import', ['dir' => $this->dir, '--fresh' => true])->assertSuccessful();
        $this->assertSame(4, DB::table('zusatzfeld_werte')->count());
    }
}
