<?php

namespace App\Http\Controllers;

use App\Http\Requests\PrunksitzungRequest;
use App\Http\Requests\SitzplatzStatusRequest;
use App\Http\Requests\StuhlplanImportRequest;
use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Services\LogoService;
use App\Services\SitzplatzStatusService;
use App\Services\StuhlplanImport;
use App\Support\Platzetiketten;
use App\Support\Saalplan;
use App\Support\Tischetiketten;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;

class PrunksitzungController extends Controller
{
    public function index(): View
    {
        return view('prunksitzungen.index', [
            'prunksitzungen' => Prunksitzung::withCount(['sitzplaetze' => fn ($q) => $q->where(fn ($w) => $w->where('zusatz', '')->orWhere('status', '!=', Sitzplatz::AUS))])->orderByDesc('datum')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $letzte = Prunksitzung::orderByDesc('datum')->first();

        return view('prunksitzungen.create', ['prunksitzung' => new Prunksitzung([
            'name' => Prunksitzung::naechsterName(),
            'einlass' => $letzte?->einlassKurz() ?? Prunksitzung::DEFAULT_EINLASS,
            'beginn' => $letzte?->beginnKurz() ?? Prunksitzung::DEFAULT_BEGINN,
            'preis_normal' => $letzte?->preis_normal,
            'preis_aktiv' => $letzte?->preis_aktiv,
            'preis_frei' => $letzte?->preis_frei ?? '0.00',
            'saalaufteilung' => $letzte?->saalaufteilung ?? Saalplan::STANDARD_AUFTEILUNG,
        ])]);
    }

    public function store(PrunksitzungRequest $request, LogoService $logos): RedirectResponse
    {
        $prunksitzung = Prunksitzung::create($request->safe()->except(['logo', 'logo_entfernen']));

        if ($request->hasFile('logo')) {
            $logos->speichern($prunksitzung, $request->file('logo'));
        }

        return redirect()->route('prunksitzungen.show', $prunksitzung)->with('status', 'Veranstaltung wurde angelegt. Jetzt kannst du den Stuhlplan importieren.');
    }

    public function show(Prunksitzung $prunksitzung): View
    {
        $sitzplaetze = $prunksitzung->sitzplaetze()->get();
        // Zählung: reguläre Plätze und eingeschaltete Zusatzplätze; ausgeschaltete Zusatzplätze separat.
        $aktive = $sitzplaetze->reject(fn (Sitzplatz $p) => $p->istZusatzplatz() && $p->istAus());
        $zusatzplaetze = $sitzplaetze->filter(fn (Sitzplatz $p) => $p->istZusatzplatz());
        $saalplan = Saalplan::aufbauen($sitzplaetze, $prunksitzung->saalaufteilung);

        return view('prunksitzungen.show', [
            'prunksitzung' => $prunksitzung,
            'saalplan' => $saalplan,
            'blockBreiten' => Saalplan::blockBreiten($saalplan),
            'statusZaehler' => $aktive->countBy('status')->sortKeys(),
            'anzahl' => $aktive->count(),
            'hatStuhlplan' => $sitzplaetze->isNotEmpty(),
            'hatLogo' => $prunksitzung->logo()->exists(),
            'zusatzAus' => $zusatzplaetze->filter(fn (Sitzplatz $p) => $p->istAus())->count(),
            'zusatzGesamt' => $zusatzplaetze->count(),
        ]);
    }

    public function edit(Prunksitzung $prunksitzung): View
    {
        return view('prunksitzungen.edit', ['prunksitzung' => $prunksitzung->load('logo')]);
    }

    public function update(PrunksitzungRequest $request, Prunksitzung $prunksitzung, LogoService $logos): RedirectResponse
    {
        $prunksitzung->update($request->safe()->except(['logo', 'logo_entfernen']));

        if ($request->hasFile('logo')) {
            $logos->speichern($prunksitzung, $request->file('logo'));
        } elseif ($request->boolean('logo_entfernen')) {
            $logos->entfernen($prunksitzung);
        }

        return redirect()->route('prunksitzungen.index')->with('status', 'Veranstaltung wurde gespeichert.');
    }

    public function destroy(Prunksitzung $prunksitzung): RedirectResponse
    {
        $prunksitzung->delete();

        return redirect()->route('prunksitzungen.index')->with('status', 'Veranstaltung wurde gelöscht.');
    }

    public function importStuhlplan(StuhlplanImportRequest $request, Prunksitzung $prunksitzung, StuhlplanImport $import): RedirectResponse
    {
        $datei = $request->file('datei');

        try {
            $ergebnis = $import->import($prunksitzung, $datei->getRealPath(), $datei->getClientOriginalExtension());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['datei' => $e->getMessage()]);
        }

        $meldung = "Stuhlplan importiert: {$ergebnis['importiert']} Plätze";
        if ($ergebnis['uebersprungen'] > 0) {
            $meldung .= ", {$ergebnis['uebersprungen']} Zeilen übersprungen";
        }

        return redirect()->route('prunksitzungen.show', $prunksitzung)
            ->with('status', $meldung.'.')
            ->with('importFehler', $ergebnis['fehler']);
    }

    public function updateStatus(SitzplatzStatusRequest $request, Prunksitzung $prunksitzung, SitzplatzStatusService $service): RedirectResponse
    {
        $status = $request->validated('status');

        $ergebnis = $service->setzen(
            $prunksitzung,
            $request->validated('plaetze'),
            $status,
            (int) $request->user()->id,
            $request->validated('kategorie') ?? Sitzplatz::STANDARD_KATEGORIE,
        );

        if ($ergebnis['fehler'] !== []) {
            return back()->withErrors(['plaetze' => $ergebnis['fehler']]);
        }

        $geaendert = $ergebnis['geaendert'];
        $meldung = "{$geaendert} ".($geaendert === 1 ? 'Platz' : 'Plätze').' auf „'.Sitzplatz::STATUS[$status].'“ gesetzt';
        if ($status === Sitzplatz::VERKAUFT) {
            $meldung .= ' und in den Warenkorb gelegt';
        }

        return redirect()->route('prunksitzungen.show', $prunksitzung)->with('status', $meldung.'.');
    }

    public function destroyStuhlplan(Prunksitzung $prunksitzung): RedirectResponse
    {
        $prunksitzung->sitzplaetze()->delete();

        return redirect()->route('prunksitzungen.show', $prunksitzung)->with('status', 'Der Stuhlplan wurde gelöscht.');
    }

    /**
     * Liefert das Logo der Veranstaltung (nur für angemeldete Benutzer).
     */
    public function logo(Prunksitzung $prunksitzung): Response
    {
        $logo = $prunksitzung->logo()->firstOrFail();

        return response($logo->binaer(), 200, [
            'Content-Type' => $logo->mime,
            'Content-Disposition' => 'inline; filename="logo-'.$prunksitzung->id.'.'.($logo->mime === 'image/png' ? 'png' : 'jpg').'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Druckseite mit Platzetiketten (DIN-A4-Etikettenbogen, Standard Zweckform L4736REV: 4 × 12) für alle Plätze
     * der Veranstaltung.
     */
    public function etiketten(Request $request, Prunksitzung $prunksitzung): View
    {
        return $this->etikettenSeite($request, $prunksitzung, 'platz');
    }

    /**
     * Druckseite mit Tischetiketten (DIN-A4-Etikettenbogen, Standard Zweckform L4737REV: 3 × 9), je Tisch zwei.
     */
    public function tischetiketten(Request $request, Prunksitzung $prunksitzung): View
    {
        return $this->etikettenSeite($request, $prunksitzung, 'tisch');
    }

    /**
     * Druckseite mit dem Saalplan (DIN A4 oder A3, jeweils hochkant), wahlweise mit eingeschalteten
     * Zusatzplätzen (A-Plätzen). A3 hat dasselbe Seitenverhältnis: Das Layout wird in A4-Maßen berechnet
     * und in der Ansicht mit dem Faktor skaliert.
     */
    public function saalplan(Request $request, Prunksitzung $prunksitzung): View
    {
        $einstellungen = $request->validate([
            'a_plaetze' => ['nullable', 'boolean'],
            'format' => ['nullable', 'in:a4,a3'],
        ]);
        $mitZusatzplaetzen = (bool) ($einstellungen['a_plaetze'] ?? false);
        $format = $einstellungen['format'] ?? 'a4';

        $sitzplaetze = $prunksitzung->sitzplaetze()->get();
        $saalplan = Saalplan::aufbauen($sitzplaetze, $prunksitzung->saalaufteilung);
        $maxTischeJeReihe = max(1, array_sum(Saalplan::blockBreiten($saalplan)));

        $istAktiv = fn (?Sitzplatz $platz) => $platz !== null && ! $platz->istAus();
        $tische = collect($saalplan)->flatten(2);
        $zeigeVorne = $mitZusatzplaetzen && $tische->contains(fn ($t) => $istAktiv($t['links_vorne']) || $istAktiv($t['rechts_vorne']));
        $zeigeHinten = $mitZusatzplaetzen && $tische->contains(fn ($t) => $istAktiv($t['links_hinten']) || $istAktiv($t['rechts_hinten']));

        $sitzReihen = max(1, (int) $tische->map(fn ($t) => max($t['links']->count(), $t['rechts']->count()))->max()) + (int) $zeigeVorne + (int) $zeigeHinten;
        $reihenAnzahl = max(1, count($saalplan));

        $maxBloecke = max(1, (int) collect($saalplan)->map(fn ($reihe) => count($reihe))->max());
        $tischAbstand = 3.0;
        $blockAbstand = 8.0;

        // Verfügbare Höhe für die Tischreihen auf A4 hochkant (297 mm): abzüglich Rand, Überschrift, Bühne und Reihenabstände.
        $sitzHoehe = round(min(6.0, max(2.5, (297 - 10 - 45 - ($reihenAnzahl - 1) * 7) / ($reihenAnzahl * $sitzReihen))), 2);
        // Verfügbare Breite 200 mm: Tischbreite begrenzen, damit alle Tische einer Reihe nebeneinander passen.
        $tischBreite = round(min(30.0, max(12.0, (200 - ($maxTischeJeReihe - $maxBloecke) * $tischAbstand - ($maxBloecke - 1) * $blockAbstand) / $maxTischeJeReihe)), 2);

        return view('prunksitzungen.saalplan', [
            'prunksitzung' => $prunksitzung,
            'saalplan' => $saalplan,
            'blockBreiten' => Saalplan::blockBreiten($saalplan),
            'mitZusatzplaetzen' => $mitZusatzplaetzen,
            'format' => strtoupper($format),
            'faktor' => $format === 'a3' ? 420 / 297 : 1.0,
            'zeigeVorne' => $zeigeVorne,
            'zeigeHinten' => $zeigeHinten,
            'sitzHoehe' => $sitzHoehe,
            'tischBreite' => $tischBreite,
            'tischAbstand' => $tischAbstand,
            'blockAbstand' => $blockAbstand,
            'hatStuhlplan' => $sitzplaetze->isNotEmpty(),
        ]);
    }

    /**
     * Gemeinsame Druckseite für Platz- und Tischetiketten.
     *
     * @param  'platz'|'tisch'  $art
     */
    private function etikettenSeite(Request $request, Prunksitzung $prunksitzung, string $art): View
    {
        $tisch = $art === 'tisch';
        $bogen = $tisch ? Tischetiketten::bogen() : Platzetiketten::bogen();
        $sitzplaetze = $prunksitzung->sitzplaetze()->get();
        $etiketten = $tisch ? Tischetiketten::fuer($sitzplaetze) : Platzetiketten::fuer($sitzplaetze);

        $einstellungen = $request->validate([
            'breite' => ['nullable', 'numeric', 'min:20', 'max:105'],
            'hoehe' => ['nullable', 'numeric', 'min:10', 'max:148'],
            'abstand_horizontal' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'abstand_vertikal' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'rand_links' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'rand_oben' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'ueberspringen' => ['nullable', 'integer', 'min:0', 'max:'.($bogen['spalten'] * $bogen['reihen'] - 1)],
        ]);

        $breite = (float) ($einstellungen['breite'] ?? $bogen['breite']);
        $hoehe = (float) ($einstellungen['hoehe'] ?? $bogen['hoehe']);
        $abstandHorizontal = (float) ($einstellungen['abstand_horizontal'] ?? $bogen['spaltenabstand']);
        $abstandVertikal = (float) ($einstellungen['abstand_vertikal'] ?? $bogen['zeilenabstand']);
        $randLinks = (float) ($einstellungen['rand_links'] ?? $bogen['rand_links']);
        $randOben = (float) ($einstellungen['rand_oben'] ?? $bogen['rand_oben']);
        $ueberspringen = (int) ($einstellungen['ueberspringen'] ?? 0);

        $reihen = Platzetiketten::passendeReihen($hoehe, $abstandVertikal, $randOben, $bogen['reihen']);

        return view('prunksitzungen.etiketten', [
            'prunksitzung' => $prunksitzung,
            'art' => $art,
            'titel' => $tisch ? 'Tischetiketten' : 'Platzetiketten',
            'formularRoute' => $tisch ? 'prunksitzungen.tischetiketten' : 'prunksitzungen.etiketten',
            'bogenName' => $bogen['bezeichnung'],
            'boegen' => $reihen > 0 ? Platzetiketten::boegen($etiketten, $bogen['spalten'] * $reihen, $ueberspringen) : [],
            'anzahl' => count($etiketten),
            'anzahlZusatz' => $tisch ? 0 : count(array_filter($etiketten, fn (array $e) => $e['zusatz'])),
            'spalten' => $bogen['spalten'],
            'reihen' => $reihen,
            'wunschReihen' => $bogen['reihen'],
            'breite' => $breite,
            'hoehe' => $hoehe,
            'abstandHorizontal' => $abstandHorizontal,
            'abstandVertikal' => $abstandVertikal,
            'randLinks' => $randLinks,
            'randOben' => $randOben,
            'ueberspringen' => $ueberspringen,
            'passtBreite' => Platzetiketten::passtInDieBreite($breite, $abstandHorizontal, $randLinks, $bogen['spalten']),
            'maxHoehe' => round((Platzetiketten::SEITE_HOEHE - $randOben - ($bogen['reihen'] - 1) * $abstandVertikal) / $bogen['reihen'], 2),
        ]);
    }
}
