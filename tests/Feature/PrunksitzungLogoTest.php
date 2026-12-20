<?php

namespace Tests\Feature;

use App\Models\Prunksitzung;
use App\Models\PrunksitzungLogo;
use App\Models\User;
use App\Services\LogoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Tests\TestCase;

class PrunksitzungLogoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Minimales PNG mit gültigem Kopf (für die Größenprüfung genügt der IHDR-Block).
     */
    private function png(int $breite = 300, int $hoehe = 120, int $auffuellen = 0): string
    {
        $ihdr = pack('NNCCCCC', $breite, $hoehe, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.$ihdr.pack('N', crc32('IHDR'.$ihdr)).str_repeat("\0", $auffuellen);
    }

    /**
     * Minimales JPEG mit Start-of-Frame-Block.
     */
    private function jpeg(int $breite = 200, int $hoehe = 100): string
    {
        return "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00"
            ."\xFF\xC0\x00\x11\x08".pack('nn', $hoehe, $breite)."\x03\x01\x11\x00\x02\x11\x00\x03\x11\x00\xFF\xD9";
    }

    private function datei(string $name, string $inhalt): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $inhalt);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return array_merge([
            'name' => '1. Prunksitzung',
            'datum' => '2028-01-29',
            'einlass' => '18:30',
            'beginn' => '19:31',
            'preis_normal' => '15',
            'preis_aktiv' => '10',
            'preis_frei' => '0',
        ], $overrides);
    }

    public function test_a_png_logo_is_imported_when_creating_a_session(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('prunksitzungen.store'), $this->data(['logo' => $this->datei('mein-logo.png', $this->png(300, 120))]))
            ->assertSessionHasNoErrors();

        $logo = Prunksitzung::firstOrFail()->logo;
        $this->assertSame('mein-logo.png', $logo->dateiname);
        $this->assertSame('image/png', $logo->mime);
        $this->assertSame(300, $logo->breite);
        $this->assertSame(120, $logo->hoehe);
        $this->assertSame($this->png(300, 120), $logo->binaer());
    }

    public function test_a_jpeg_logo_is_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('prunksitzungen.store'), $this->data(['logo' => $this->datei('logo.jpg', $this->jpeg(200, 100))]))
            ->assertSessionHasNoErrors();

        $logo = Prunksitzung::firstOrFail()->logo;
        $this->assertSame('image/jpeg', $logo->mime);
        $this->assertSame([200, 100], [$logo->breite, $logo->hoehe]);
    }

    public function test_a_session_without_logo_works(): void
    {
        $this->actingAs(User::factory()->create())->post(route('prunksitzungen.store'), $this->data())->assertSessionHasNoErrors();

        $this->assertNull(Prunksitzung::firstOrFail()->logo);
    }

    public function test_the_logo_is_shown_on_the_edit_and_seating_plan_pages(): void
    {
        $p = Prunksitzung::factory()->create();
        PrunksitzungLogo::factory()->create(['prunksitzung_id' => $p->id, 'dateiname' => 'wappen.png']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('prunksitzungen.edit', $p))
            ->assertSee('src="'.route('prunksitzungen.logo', $p), false)
            ->assertSee('wappen.png')
            ->assertSee('Logo ersetzen')
            ->assertSee('Logo entfernen');
        $this->get(route('prunksitzungen.show', $p))->assertSee(route('prunksitzungen.logo', $p), false);
    }

    public function test_the_logo_preview_next_to_the_import_field_uses_ten_percent_of_the_resolution(): void
    {
        $p = Prunksitzung::factory()->create();
        PrunksitzungLogo::factory()->create(['prunksitzung_id' => $p->id, 'breite' => 300, 'hoehe' => 120]);

        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.edit', $p))
            ->assertSee('width:30px;height:12px', false)
            ->assertSee('id="logoVorschau"', false);
        $this->get(route('prunksitzungen.create'))->assertSee('id="logoVorschau"', false)->assertSee('id="logoDatei"', false);
    }

    public function test_without_a_logo_the_pages_offer_the_import_only(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.edit', $p))
            ->assertSee('Logo importieren')
            ->assertDontSee('Logo entfernen')
            ->assertSee('enctype="multipart/form-data"', false);
        $this->get(route('prunksitzungen.show', $p))->assertDontSee(route('prunksitzungen.logo', $p), false);
        $this->get(route('prunksitzungen.create'))->assertSee('Logo für das Ticket')->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_the_logo_is_served_with_the_right_headers_to_logged_in_users_only(): void
    {
        $p = Prunksitzung::factory()->create();
        PrunksitzungLogo::factory()->create(['prunksitzung_id' => $p->id]);

        $this->get(route('prunksitzungen.logo', $p))->assertRedirect(route('login'));

        $antwort = $this->actingAs(User::factory()->create())->get(route('prunksitzungen.logo', $p))->assertOk();
        $this->assertSame('image/png', $antwort->headers->get('Content-Type'));
        $this->assertSame('nosniff', $antwort->headers->get('X-Content-Type-Options'));
        $this->assertStringStartsWith("\x89PNG", $antwort->getContent());
    }

    public function test_a_session_without_logo_returns_404_for_the_image(): void
    {
        $p = Prunksitzung::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('prunksitzungen.logo', $p))->assertNotFound();
    }

    public function test_the_logo_can_be_replaced(): void
    {
        $p = Prunksitzung::factory()->create();
        PrunksitzungLogo::factory()->create(['prunksitzung_id' => $p->id]);

        $this->actingAs(User::factory()->create())
            ->put(route('prunksitzungen.update', $p), $this->data(['name' => $p->name, 'logo' => $this->datei('neu.jpg', $this->jpeg(640, 480))]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, PrunksitzungLogo::count());
        $logo = $p->fresh()->logo;
        $this->assertSame('neu.jpg', $logo->dateiname);
        $this->assertSame('image/jpeg', $logo->mime);
        $this->assertSame([640, 480], [$logo->breite, $logo->hoehe]);
    }

    public function test_saving_without_a_file_keeps_the_logo(): void
    {
        $p = Prunksitzung::factory()->create();
        PrunksitzungLogo::factory()->create(['prunksitzung_id' => $p->id, 'dateiname' => 'bleibt.png']);

        $this->actingAs(User::factory()->create())
            ->put(route('prunksitzungen.update', $p), $this->data(['name' => $p->name, 'datum' => '2029-02-02']))
            ->assertSessionHasNoErrors();

        $this->assertSame('bleibt.png', $p->fresh()->logo->dateiname);
    }

    public function test_the_logo_can_be_removed(): void
    {
        $p = Prunksitzung::factory()->create();
        PrunksitzungLogo::factory()->create(['prunksitzung_id' => $p->id]);

        $this->actingAs(User::factory()->create())
            ->put(route('prunksitzungen.update', $p), $this->data(['name' => $p->name, 'logo_entfernen' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertNull($p->fresh()->logo);
        $this->assertSame(0, PrunksitzungLogo::count());
    }

    public function test_deleting_a_session_deletes_its_logo(): void
    {
        $p = Prunksitzung::factory()->create();
        $anderes = PrunksitzungLogo::factory()->create();
        PrunksitzungLogo::factory()->create(['prunksitzung_id' => $p->id]);

        $this->actingAs(User::factory()->create())->delete(route('prunksitzungen.destroy', $p));

        $this->assertSame(1, PrunksitzungLogo::count());
        $this->assertModelExists($anderes);
    }

    public function test_only_png_and_jpeg_files_are_accepted(): void
    {
        $user = User::factory()->create();
        $gif = 'GIF89a'.pack('vv', 10, 10)."\x00\x00\x00;";
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        $this->actingAs($user)->post(route('prunksitzungen.store'), $this->data(['name' => 'A', 'logo' => $this->datei('logo.svg', $svg)]))->assertSessionHasErrors('logo');
        $this->post(route('prunksitzungen.store'), $this->data(['name' => 'B', 'logo' => $this->datei('logo.gif', $gif)]))->assertSessionHasErrors('logo');
        $this->post(route('prunksitzungen.store'), $this->data(['name' => 'C', 'logo' => $this->datei('logo.pdf', '%PDF-1.4')]))->assertSessionHasErrors('logo');

        $this->assertSame(0, Prunksitzung::count());
    }

    public function test_the_content_must_really_be_an_image(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('prunksitzungen.store'), $this->data(['logo' => $this->datei('logo.png', 'das ist kein Bild')]))
            ->assertSessionHasErrors(['logo' => 'Das Logo muss ein gültiges PNG- oder JPG-Bild sein.']);
        // GIF-Inhalt unter .png-Endung
        $this->post(route('prunksitzungen.store'), $this->data(['logo' => $this->datei('logo.png', 'GIF89a'.pack('vv', 10, 10)."\x00\x00\x00;")]))
            ->assertSessionHasErrors('logo');

        $this->assertSame(0, Prunksitzung::count());
    }

    public function test_oversized_images_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('prunksitzungen.store'), $this->data(['logo' => $this->datei('breit.png', $this->png(4001, 100))]))
            ->assertSessionHasErrors(['logo' => 'Das Logo darf höchstens 4000 × 4000 Pixel groß sein.']);
        $this->post(route('prunksitzungen.store'), $this->data(['logo' => $this->datei('gross.png', $this->png(100, 100, 2 * 1024 * 1024 + 10))]))
            ->assertSessionHasErrors('logo');
        $this->post(route('prunksitzungen.store'), $this->data(['name' => 'Maximal', 'logo' => $this->datei('ok.png', $this->png(4000, 4000))]))
            ->assertSessionHasNoErrors();
    }

    public function test_a_failed_logo_does_not_change_an_existing_session(): void
    {
        $p = Prunksitzung::factory()->create(['name' => 'Alt']);
        PrunksitzungLogo::factory()->create(['prunksitzung_id' => $p->id, 'dateiname' => 'bleibt.png']);

        $this->actingAs(User::factory()->create())
            ->put(route('prunksitzungen.update', $p), $this->data(['name' => 'Neu', 'logo' => $this->datei('kaputt.png', 'kein bild')]))
            ->assertSessionHasErrors('logo');

        $this->assertSame('Alt', $p->fresh()->name);
        $this->assertSame('bleibt.png', $p->fresh()->logo->dateiname);
    }

    public function test_logos_belong_to_their_own_session(): void
    {
        $a = Prunksitzung::factory()->create();
        $b = Prunksitzung::factory()->create();
        PrunksitzungLogo::factory()->create(['prunksitzung_id' => $a->id]);

        $this->assertNotNull($a->logo);
        $this->assertNull($b->logo);
    }

    public function test_the_model_provides_the_data_for_printing_later(): void
    {
        $logo = PrunksitzungLogo::factory()->create();

        $this->assertStringStartsWith('data:image/png;base64,', $logo->dataUri());
        $this->assertStringStartsWith("\x89PNG", $logo->binaer());
        $this->assertSame('1 KB', $logo->groesseLesbar());
        $this->assertSame('2,0 MB', PrunksitzungLogo::factory()->make(['groesse' => 2 * 1024 * 1024])->groesseLesbar());
    }

    public function test_the_service_checks_images_by_their_content(): void
    {
        $service = new LogoService;

        $this->assertSame(['mime' => 'image/png', 'breite' => 10, 'hoehe' => 20], $service->pruefen($this->png(10, 20)));

        $this->expectException(InvalidArgumentException::class);
        $service->pruefen('<?php echo 1;');
    }
}
