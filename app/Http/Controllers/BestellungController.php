<?php

namespace App\Http\Controllers;

use App\Models\Bestellung;
use App\Models\BestellungMitglied;
use App\Models\Mitglied;
use App\Models\User;
use App\Services\BestellungMitgliederService;
use App\Services\BestellungService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class BestellungController extends Controller
{
    public function index(): View
    {
        $bestellungen = Bestellung::with(['positionen', 'mitglieder'])->orderByDesc('id')->paginate(50);

        return view('bestellungen.index', [
            'bestellungen' => $bestellungen,
            'mitgliedernamen' => $this->mitgliedernamen($bestellungen->getCollection()->flatMap->mitglieder->pluck('mitglied_id')),
            'benutzer' => User::whereIn('id', $bestellungen->pluck('user_id')->merge($bestellungen->pluck('storniert_von_user_id'))->filter()->unique())->pluck('name', 'id'),
            'gesamtTickets' => (int) Bestellung::aktiv()->sum('anzahl_tickets'),
            'gesamtSumme' => (float) Bestellung::aktiv()->sum('summe'),
            'anzahlBestellungen' => Bestellung::aktiv()->count(),
            'anzahlStorniert' => Bestellung::count() - Bestellung::aktiv()->count(),
        ]);
    }

    public function stornieren(Request $request, Bestellung $bestellung, BestellungService $service): RedirectResponse
    {
        $freigegeben = $service->stornieren($bestellung, (int) $request->user()->id);

        if ($freigegeben === null) {
            return redirect()->route('bestellungen.index')->withErrors(['storno' => "Bestellung Nr. {$bestellung->id} ist bereits storniert."]);
        }

        return redirect()->route('bestellungen.index')->with(
            'status',
            "Bestellung Nr. {$bestellung->id} storniert: {$freigegeben} ".($freigegeben === 1 ? 'Platz ist' : 'Plätze sind').' wieder frei.',
        );
    }

    public function bezahlt(Bestellung $bestellung): RedirectResponse
    {
        if ($bestellung->istStorniert() || ! $bestellung->istUnbezahlt()) {
            return $this->abgelehnt('status', "Bestellung Nr. {$bestellung->id} kann nicht als bezahlt markiert werden.");
        }

        $bestellung->update(['status' => Bestellung::BEZAHLT]);

        return redirect()->route('bestellungen.index')->with('status', "Bestellung Nr. {$bestellung->id} ist als bezahlt markiert.");
    }

    public function gedruckt(Bestellung $bestellung): RedirectResponse
    {
        if ($bestellung->istStorniert() || $bestellung->status !== Bestellung::BEZAHLT) {
            return $this->abgelehnt('status', "Bestellung Nr. {$bestellung->id} kann nur nach der Bezahlung als gedruckt markiert werden.");
        }

        $bestellung->update(['status' => Bestellung::GEDRUCKT]);

        return redirect()->route('bestellungen.index')->with('status', "Bestellung Nr. {$bestellung->id} ist als gedruckt markiert.");
    }

    public function mitglieder(Request $request, Bestellung $bestellung, BestellungMitgliederService $service): View|RedirectResponse
    {
        if (! $bestellung->mitgliederAenderbar()) {
            return $this->abgelehnt('mitglieder', "Zu Bestellung Nr. {$bestellung->id} lassen sich keine Mitglieder mehr hinzufügen.");
        }

        $zugeordnet = $bestellung->mitglieder()->pluck('mitglied_id');
        $suche = trim((string) $request->query('q'));

        $treffer = $suche === '' ? collect() : Mitglied::aktiv()
            ->whereNotIn('id', $zugeordnet)
            ->where(function ($w) use ($suche) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $suche).'%';
                $w->where('name', 'like', $like)
                    ->orWhere('vorname', 'like', $like)
                    ->orWhere('ort', 'like', $like)
                    ->orWhere('id', $suche);
            })
            ->orderBy('name')->orderBy('vorname')->orderBy('id')
            ->limit(25)->get();

        return view('bestellungen.mitglieder', [
            'bestellung' => $bestellung,
            'suche' => $suche,
            'treffer' => $treffer,
            'belegt' => $treffer->mapWithKeys(fn (Mitglied $m) => [$m->id => $service->konflikt($bestellung, $m->id)])->filter(),
            'jahre' => $bestellung->jahre(),
            'zugeordnet' => $this->mitgliedernamen($zugeordnet),
        ]);
    }

    public function mitgliedHinzufuegen(Request $request, Bestellung $bestellung, BestellungMitgliederService $service): RedirectResponse
    {
        if (! $bestellung->mitgliederAenderbar()) {
            return $this->abgelehnt('mitglieder', "Zu Bestellung Nr. {$bestellung->id} lassen sich keine Mitglieder mehr hinzufügen.");
        }

        $daten = $request->validate(['mitglied_id' => ['required', 'integer', 'exists:mitglieder,id']]);

        $konflikt = $service->hinzufuegen($bestellung, (int) $daten['mitglied_id']);
        if ($konflikt !== null) {
            return back()->withErrors(['mitglied_id' => $this->konfliktMeldung($daten['mitglied_id'], $konflikt)]);
        }

        return redirect()->route('bestellungen.mitglieder', ['bestellung' => $bestellung, 'q' => $request->input('q')])
            ->with('status', 'Mitglied wurde hinzugefügt.');
    }

    public function mitgliedEntfernen(Bestellung $bestellung, int $mitglied): RedirectResponse
    {
        if (! $bestellung->mitgliederAenderbar()) {
            return $this->abgelehnt('mitglieder', "Bei Bestellung Nr. {$bestellung->id} lassen sich keine Mitglieder mehr ändern.");
        }

        $bestellung->mitglieder()->where('mitglied_id', $mitglied)->delete();

        return redirect()->route('bestellungen.mitglieder', $bestellung)->with('status', 'Mitglied wurde entfernt.');
    }

    /**
     * Liste der in Bestellungen eingetragenen Mitglieder, filterbar nach Veranstaltungsjahr.
     */
    public function mitgliederliste(Request $request): View
    {
        $bestellungen = Bestellung::aktiv()->has('mitglieder')->with(['mitglieder', 'positionen.prunksitzung'])->orderBy('id')->get();

        $zeilen = $bestellungen->flatMap(fn (Bestellung $b) => $b->mitglieder->flatMap(
            fn (BestellungMitglied $z) => collect($b->jahre())->map(fn (int $jahr) => [
                'mitglied_id' => $z->mitglied_id,
                'bestellung' => $b,
                'jahr' => $jahr,
            ]),
        ));

        $jahre = $zeilen->pluck('jahr')->unique()->sortDesc()->values();
        $filter = (string) $request->query('jahr', (string) ($jahre->first() ?? 'alle'));
        $gewaehlt = $filter === 'alle' ? null : (int) $filter;
        $namen = $this->mitgliedernamen($zeilen->pluck('mitglied_id'));

        $zeilen = $zeilen
            ->when($gewaehlt !== null, fn ($z) => $z->where('jahr', $gewaehlt))
            ->sortBy([fn ($a, $b) => strcasecmp($namen[$a['mitglied_id']] ?? '~', $namen[$b['mitglied_id']] ?? '~'), fn ($a, $b) => $a['jahr'] <=> $b['jahr'], fn ($a, $b) => $a['bestellung']->id <=> $b['bestellung']->id])
            ->values();

        return view('bestellungen.mitgliederliste', [
            'zeilen' => $zeilen,
            'namen' => $namen,
            'jahre' => $jahre,
            'gewaehlt' => $gewaehlt,
        ]);
    }

    /**
     * @param  array{bestellung: Bestellung, jahr: int}  $konflikt
     */
    private function konfliktMeldung(int|string $mitgliedId, array $konflikt): string
    {
        $name = Mitglied::find($mitgliedId)?->voller_name ?? 'Das Mitglied';

        return "{$name} ist {$konflikt['jahr']} schon in Bestellung Nr. {$konflikt['bestellung']->id} eingetragen. Pro Veranstaltungsjahr ist nur eine Bestellung je Mitglied möglich.";
    }

    private function abgelehnt(string $feld, string $meldung): RedirectResponse
    {
        return redirect()->route('bestellungen.index')->withErrors([$feld => $meldung]);
    }

    /**
     * Namen der Mitglieder zu den Nummern (Mitglieder liegen in der Hauptdatenbank).
     *
     * @param  Collection<int, int>  $ids
     * @return Collection<int, string>
     */
    private function mitgliedernamen(Collection $ids): Collection
    {
        return Mitglied::whereIn('id', $ids->unique()->values())->get()->mapWithKeys(fn (Mitglied $m) => [$m->id => $m->voller_name]);
    }
}
