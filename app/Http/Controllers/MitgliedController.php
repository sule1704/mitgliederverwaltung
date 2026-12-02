<?php

namespace App\Http\Controllers;

use App\Enums\Datentyp;
use App\Http\Requests\MitgliedRequest;
use App\Models\Adresstyp;
use App\Models\Beitragsgruppe;
use App\Models\Eigenschaftgruppe;
use App\Models\Mitglied;
use App\Models\Zusatzfeld;
use App\Models\ZusatzfeldWert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MitgliedController extends Controller
{
    public function index(Request $request): View
    {
        [$query, $status, $suche, $sort, $richtung] = $this->listQuery($request);

        $mitglieder = $query->paginate(50)->withQueryString();

        return view('mitglieder.index', compact('mitglieder', 'status', 'suche', 'sort', 'richtung'));
    }

    /**
     * CSV-Export der aktuellen Liste (Filter, Suche und Sortierung, alle Seiten).
     */
    public function export(Request $request): StreamedResponse
    {
        [$query] = $this->listQuery($request);

        $header = [
            'Nr.', 'Anrede', 'Titel', 'Name', 'Vorname', 'Adressierungszusatz', 'Straße', 'PLZ', 'Ort', 'Staat',
            'E-Mail', 'Telefon privat', 'Telefon dienstlich', 'Handy', 'Geburtsdatum', 'Beitragsgruppe',
            'Eintritt', 'Austritt', 'Kündigung', 'Sterbetag',
        ];

        return response()->streamDownload(function () use ($query, $header) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8-BOM, damit Excel Umlaute richtig liest
            fputcsv($out, $header, ';', '"', '');

            foreach ($query->lazy(500) as $m) {
                fputcsv($out, array_map($this->csvCell(...), [
                    $m->id, $m->anrede, $m->titel, $m->name, $m->vorname, $m->adressierungszusatz, $m->strasse,
                    $m->plz, $m->ort, $m->staat, $m->email, $m->telefon_privat, $m->telefon_dienstlich, $m->handy,
                    $m->geburtsdatum?->format('d.m.Y'), $m->beitragsgruppe?->bezeichnung,
                    $m->eintritt?->format('d.m.Y'), $m->austritt?->format('d.m.Y'),
                    $m->kuendigung?->format('d.m.Y'), $m->sterbetag?->format('d.m.Y'),
                ]), ';', '"', '');
            }
            fclose($out);
        }, 'mitglieder-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Verhindert, dass Excel Zellen als Formel auslegt (CSV-Injection). Telefonnummern wie "+49 30 123" bleiben unverändert.
     */
    private function csvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && str_contains("=@\t\r", $text[0])) {
            return "'".$text;
        }

        if ($text !== '' && str_contains('+-', $text[0]) && ! preg_match('/^[+-][\d\s()\/.-]+$/', $text)) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * @return array{0: Builder<Mitglied>, 1: string, 2: string, 3: string, 4: string}
     */
    private function listQuery(Request $request): array
    {
        $status = in_array($request->query('status'), ['aktiv', 'ausgetreten', 'alle'], true)
            ? $request->query('status')
            : 'aktiv';
        $suche = trim((string) $request->query('q'));
        $spalten = ['id', 'name', 'ort', 'email', 'beitragsgruppe', 'eintritt', 'austritt'];
        $sort = in_array($request->query('sort'), $spalten, true) ? $request->query('sort') : 'name';
        $richtung = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $query = Mitglied::with('beitragsgruppe')
            ->when($status === 'aktiv', fn ($q) => $q->aktiv())
            ->when($status === 'ausgetreten', fn ($q) => $q->ausgetreten())
            ->when($suche !== '', function ($q) use ($suche) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $suche).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('vorname', 'like', $like)
                    ->orWhere('ort', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('id', $suche));
            })
            ->when(
                $sort === 'beitragsgruppe',
                fn ($q) => $q->orderBy(Beitragsgruppe::select('bezeichnung')->whereColumn('beitragsgruppen.id', 'mitglieder.beitragsgruppe_id'), $richtung),
                fn ($q) => $q->orderBy($sort, $richtung),
            )
            ->orderBy('name')->orderBy('vorname')->orderBy('id');

        return [$query, $status, $suche, $sort, $richtung];
    }

    public function create(): View
    {
        return view('mitglieder.create', $this->formData(new Mitglied([
            'adresstyp_id' => 1,
            'personenart' => 'n',
            'staat' => 'DE',
            'eintritt' => now(),
        ])));
    }

    public function store(MitgliedRequest $request): RedirectResponse
    {
        $mitglied = Mitglied::create($request->safe()->except(['eigenschaften', 'zusatzfelder']) + ['eingabedatum' => now()->toDateString()]);
        $this->saveRelations($mitglied, $request);

        return redirect()->route('mitglieder.edit', $mitglied)->with('status', 'Mitglied wurde angelegt.');
    }

    public function edit(Mitglied $mitglied): View
    {
        return view('mitglieder.edit', $this->formData($mitglied));
    }

    public function update(MitgliedRequest $request, Mitglied $mitglied): RedirectResponse
    {
        $mitglied->update($request->safe()->except(['eigenschaften', 'zusatzfelder']) + ['letzte_aenderung' => now()->toDateString()]);
        $this->saveRelations($mitglied, $request);

        return redirect()->route('mitglieder.edit', $mitglied)->with('status', 'Mitglied wurde gespeichert.');
    }

    public function destroy(Mitglied $mitglied): RedirectResponse
    {
        $mitglied->delete();

        return redirect()->route('mitglieder.index')->with('status', 'Mitglied wurde gelöscht.');
    }

    private function saveRelations(Mitglied $mitglied, MitgliedRequest $request): void
    {
        $mitglied->eigenschaften()->sync($request->validated('eigenschaften', []));

        foreach (Zusatzfeld::all() as $feld) {
            $raw = $request->validated("zusatzfelder.{$feld->id}");
            $key = ['mitglied_id' => $mitglied->id, 'zusatzfeld_id' => $feld->id];

            if ($raw === null || $raw === '') {
                $mitglied->zusatzfeldWerte()->where('zusatzfeld_id', $feld->id)->delete();

                continue;
            }

            $value = $feld->datentyp === Datentyp::JANEIN ? (bool) $raw : $raw;
            ZusatzfeldWert::updateOrCreate($key, [Datentyp::column($feld->datentyp) => $value]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Mitglied $mitglied): array
    {
        return [
            'mitglied' => $mitglied,
            'adresstypen' => Adresstyp::orderBy('id')->get(),
            'beitragsgruppen' => Beitragsgruppe::orderBy('bezeichnung')->get(),
            'eigenschaftgruppen' => Eigenschaftgruppe::with('eigenschaften')->orderBy('bezeichnung')->get(),
            'zusatzfelder' => Zusatzfeld::orderBy('label')->get(),
            'gewaehlteEigenschaften' => $mitglied->exists ? $mitglied->eigenschaften()->pluck('eigenschaften.id')->all() : [],
            'zusatzWerte' => $mitglied->exists ? $mitglied->zusatzfeldWerte()->get()->keyBy('zusatzfeld_id') : collect(),
        ];
    }
}
