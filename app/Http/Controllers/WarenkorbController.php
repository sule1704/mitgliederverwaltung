<?php

namespace App\Http\Controllers;

use App\Models\Prunksitzung;
use App\Services\WarenkorbService;
use App\Support\Geld;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarenkorbController extends Controller
{
    public function index(Request $request, WarenkorbService $warenkorb): View
    {
        $positionen = $warenkorb->positionen((int) $request->user()->id);

        return view('warenkorb.index', [
            'positionen' => $positionen,
            'gesamt' => $positionen->sum('anzahl'),
            'gesamtsumme' => round($positionen->sum('summe'), 2),
        ]);
    }

    public function positionEntfernen(Request $request, Prunksitzung $prunksitzung, WarenkorbService $warenkorb): RedirectResponse
    {
        $anzahl = $warenkorb->positionEntfernen((int) $request->user()->id, $prunksitzung);

        return redirect()->route('warenkorb.index')->with(
            'status',
            "{$prunksitzung->name} wurde aus dem Warenkorb entfernt, {$anzahl} ".($anzahl === 1 ? 'Platz ist' : 'Plätze sind').' wieder frei.',
        );
    }

    public function checkout(Request $request, WarenkorbService $warenkorb): RedirectResponse
    {
        $bestellung = $warenkorb->checkout((int) $request->user()->id);

        if ($bestellung === null) {
            return redirect()->route('warenkorb.index')->withErrors(['checkout' => 'Der Warenkorb ist leer.']);
        }

        return redirect()->route('warenkorb.index')->with(
            'status',
            "Bestellung Nr. {$bestellung->id} abgeschlossen: {$bestellung->anzahl_tickets} ".($bestellung->anzahl_tickets === 1 ? 'Ticket' : 'Tickets').' gekauft, Summe '.Geld::format($bestellung->summe).'.',
        );
    }
}
