<?php

namespace App\Services;

use App\Models\Bestellung;
use App\Models\Sitzplatz;
use Illuminate\Support\Facades\DB;

/**
 * Storniert abgeschlossene Bestellungen. Die Bestellung bleibt zur Nachvollziehbarkeit erhalten, wird aber als
 * storniert markiert und zählt nicht mehr zum Umsatz. Ihre Plätze werden wieder frei.
 */
class BestellungService
{
    /**
     * @return int|null Anzahl der freigegebenen Plätze; null, wenn die Bestellung schon storniert war
     */
    public function stornieren(Bestellung $bestellung, int $userId): ?int
    {
        return DB::connection('veranstaltungen')->transaction(function () use ($bestellung, $userId) {
            $aktuell = Bestellung::lockForUpdate()->findOrFail($bestellung->id);
            if ($aktuell->istStorniert()) {
                return null;
            }

            // Plätze, die schon nicht mehr existieren (Stuhlplan neu importiert oder gelöscht), fehlen hier einfach.
            $plaetze = Sitzplatz::where('bestellung_id', $aktuell->id)->lockForUpdate()->get();
            foreach ($plaetze as $platz) {
                $platz->update([
                    'status' => $platz->status_vor_warenkorb === Sitzplatz::AUS ? Sitzplatz::AUS : 'frei',
                    'bestellung_id' => null,
                    'status_vor_warenkorb' => null,
                ]);
            }

            $aktuell->update(['storniert_am' => now(), 'storniert_von_user_id' => $userId]);

            return $plaetze->count();
        });
    }
}
