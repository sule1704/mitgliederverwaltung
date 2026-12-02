<?php

namespace App\Http\Controllers;

use App\Models\Bestellung;
use App\Models\User;
use App\Services\BestellungService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BestellungController extends Controller
{
    public function index(): View
    {
        $bestellungen = Bestellung::with('positionen')->orderByDesc('id')->paginate(50);

        return view('bestellungen.index', [
            'bestellungen' => $bestellungen,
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
}
