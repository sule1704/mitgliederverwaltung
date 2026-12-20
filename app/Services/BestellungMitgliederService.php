<?php

namespace App\Services;

use App\Models\Bestellung;
use App\Models\BestellungMitglied;
use Illuminate\Support\Facades\DB;

/**
 * Ordnet Mitglieder einer Bestellung zu. Pro Veranstaltungsjahr darf ein Mitglied nur in einer (nicht
 * stornierten) Bestellung eingetragen sein.
 */
class BestellungMitgliederService
{
    /**
     * Andere aktive Bestellung, in der das Mitglied in einem gemeinsamen Veranstaltungsjahr schon steht.
     *
     * @return array{bestellung: Bestellung, jahr: int}|null
     */
    public function konflikt(Bestellung $bestellung, int $mitgliedId): ?array
    {
        $jahre = $bestellung->jahre();

        $andere = Bestellung::aktiv()
            ->whereKeyNot($bestellung->id)
            ->whereHas('mitglieder', fn ($q) => $q->where('mitglied_id', $mitgliedId))
            ->with('positionen.prunksitzung')
            ->orderBy('id')
            ->get();

        foreach ($andere as $kandidat) {
            $gemeinsam = array_values(array_intersect($jahre, $kandidat->jahre()));
            if ($gemeinsam !== []) {
                return ['bestellung' => $kandidat, 'jahr' => $gemeinsam[0]];
            }
        }

        return null;
    }

    /**
     * Fügt das Mitglied hinzu (wiederholtes Hinzufügen ändert nichts).
     *
     * @return array{bestellung: Bestellung, jahr: int}|null der Konflikt, wenn das Mitglied nicht hinzugefügt wurde
     */
    public function hinzufuegen(Bestellung $bestellung, int $mitgliedId): ?array
    {
        return DB::connection('veranstaltungen')->transaction(function () use ($bestellung, $mitgliedId) {
            $konflikt = $this->konflikt($bestellung, $mitgliedId);
            if ($konflikt === null) {
                BestellungMitglied::firstOrCreate(['bestellung_id' => $bestellung->id, 'mitglied_id' => $mitgliedId]);
            }

            return $konflikt;
        });
    }
}
