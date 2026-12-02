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
     * Druckseite mit Platzetiketten (DIN-A4-Etikettenbogen, 4 Spalten) für alle Plätze der Veranstaltung.
     */
    public function etiketten(Request $request, Prunksitzung $prunksitzung): View
    {
        $einstellungen = $request->validate([
            'breite' => ['nullable', 'numeric', 'min:20', 'max:105'],
            'hoehe' => ['nullable', 'numeric', 'min:10', 'max:148'],
            'rand_links' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'rand_oben' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'ueberspringen' => ['nullable', 'integer', 'min:0', 'max:'.(Platzetiketten::SPALTEN * Platzetiketten::REIHEN - 1)],
        ]);

        $breite = (float) ($einstellungen['breite'] ?? Platzetiketten::ETIKETT_BREITE);
        $hoehe = (float) ($einstellungen['hoehe'] ?? Platzetiketten::ETIKETT_HOEHE);
        $randOben = (float) ($einstellungen['rand_oben'] ?? 0);
        $randLinks = (float) ($einstellungen['rand_links'] ?? round((Platzetiketten::SEITE_BREITE - Platzetiketten::SPALTEN * $breite) / 2, 1));
        $ueberspringen = (int) ($einstellungen['ueberspringen'] ?? 0);

        $reihen = Platzetiketten::passendeReihen($hoehe, $randOben);
        $etiketten = Platzetiketten::fuer($prunksitzung->sitzplaetze()->get());

        return view('prunksitzungen.etiketten', [
            'prunksitzung' => $prunksitzung,
            'boegen' => $reihen > 0 ? Platzetiketten::boegen($etiketten, Platzetiketten::SPALTEN * $reihen, $ueberspringen) : [],
            'anzahl' => count($etiketten),
            'anzahlZusatz' => count(array_filter($etiketten, fn (array $e) => $e['zusatz'])),
            'spalten' => Platzetiketten::SPALTEN,
            'reihen' => $reihen,
            'breite' => $breite,
            'hoehe' => $hoehe,
            'randLinks' => $randLinks,
            'randOben' => $randOben,
            'ueberspringen' => $ueberspringen,
            'passtBreite' => $randLinks + Platzetiketten::SPALTEN * $breite <= Platzetiketten::SEITE_BREITE + 0.001,
            'wunschReihen' => Platzetiketten::REIHEN,
        ]);
    }
}
