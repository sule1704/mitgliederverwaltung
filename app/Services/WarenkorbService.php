<?php

namespace App\Services;

use App\Models\Bestellposition;
use App\Models\Bestellung;
use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Warenkorb je Benutzer. Er besteht aus den Plätzen mit Status "verkauft", die dem Benutzer zugeordnet sind
 * und noch nicht ausgecheckt wurden. Eine Position ist die Summe der Plätze einer Veranstaltung.
 */
class WarenkorbService
{
    /**
     * @return Collection<int, array{prunksitzung: Prunksitzung, anzahl: int, summe: float, kategorien: array<string, array{anzahl: int, einzelpreis: float, summe: float}>, plaetze: Collection<int, string>}>
     */
    public function positionen(int $userId): Collection
    {
        return Sitzplatz::with('prunksitzung')
            ->where('warenkorb_user_id', $userId)
            ->orderBy('tisch')->orderBy('platz')->orderBy('zusatz')
            ->get()
            ->groupBy('prunksitzung_id')
            ->map(function (Collection $plaetze) {
                $prunksitzung = $plaetze->first()->prunksitzung;
                $kategorien = [];
                foreach (array_keys(Sitzplatz::KATEGORIEN) as $kategorie) {
                    $anzahl = $plaetze->filter(fn (Sitzplatz $p) => ($p->kategorie ?: Sitzplatz::STANDARD_KATEGORIE) === $kategorie)->count();
                    if ($anzahl > 0) {
                        $einzelpreis = (float) $prunksitzung->preisFuer($kategorie);
                        $kategorien[$kategorie] = ['anzahl' => $anzahl, 'einzelpreis' => $einzelpreis, 'summe' => round($einzelpreis * $anzahl, 2)];
                    }
                }

                return [
                    'prunksitzung' => $prunksitzung,
                    'anzahl' => $plaetze->count(),
                    'summe' => round(array_sum(array_column($kategorien, 'summe')), 2),
                    'kategorien' => $kategorien,
                    'plaetze' => $plaetze->map(fn (Sitzplatz $p) => $p->langeBezeichnung())->values(),
                ];
            })
            ->sortBy(fn (array $position) => $position['prunksitzung']->name)
            ->values();
    }

    /**
     * Anzahl der Tickets im Warenkorb. Fällt die Veranstaltungs-Datenbank aus, bleibt die übrige Anwendung nutzbar.
     */
    public function anzahl(int $userId): int
    {
        try {
            return Sitzplatz::where('warenkorb_user_id', $userId)->count();
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    /**
     * Entfernt eine Position: Die Plätze werden wieder frei (Zusatzplätze, die vorher aus waren, wieder aus).
     *
     * @return int Anzahl der freigegebenen Plätze
     */
    public function positionEntfernen(int $userId, Prunksitzung $prunksitzung): int
    {
        return $this->freigeben($userId, $prunksitzung->id);
    }

    /**
     * Gibt alle Plätze im Warenkorb des Benutzers frei, z. B. wenn der Benutzer gelöscht wird.
     */
    public function leeren(int $userId): int
    {
        return $this->freigeben($userId, null);
    }

    /**
     * Kauft den Warenkorb: Es entsteht eine Bestellung, die Plätze bleiben "verkauft" und verlassen den Warenkorb.
     *
     * @return Bestellung|null null, wenn der Warenkorb leer ist
     */
    public function checkout(int $userId): ?Bestellung
    {
        return DB::connection('veranstaltungen')->transaction(function () use ($userId) {
            $positionen = $this->positionen($userId);
            if ($positionen->isEmpty()) {
                return null;
            }

            $bestellung = Bestellung::create([
                'user_id' => $userId,
                'anzahl_tickets' => $positionen->sum('anzahl'),
                'summe' => round($positionen->sum('summe'), 2),
            ]);

            foreach ($positionen as $position) {
                Bestellposition::create([
                    'bestellung_id' => $bestellung->id,
                    'prunksitzung_id' => $position['prunksitzung']->id,
                    'veranstaltung' => $position['prunksitzung']->name,
                    'anzahl' => $position['anzahl'],
                    'summe' => $position['summe'],
                    'plaetze' => $position['plaetze']->implode('; '),
                    'kategorien' => $position['kategorien'],
                ]);
            }

            Sitzplatz::where('warenkorb_user_id', $userId)->update([
                'warenkorb_user_id' => null,
                'bestellung_id' => $bestellung->id,
                'updated_at' => now(),
            ]);

            return $bestellung;
        });
    }

    private function freigeben(int $userId, ?int $prunksitzungId): int
    {
        return DB::connection('veranstaltungen')->transaction(function () use ($userId, $prunksitzungId) {
            $plaetze = Sitzplatz::where('warenkorb_user_id', $userId)
                ->when($prunksitzungId !== null, fn ($q) => $q->where('prunksitzung_id', $prunksitzungId))
                ->lockForUpdate()
                ->get();

            foreach ($plaetze as $platz) {
                $platz->update([
                    'status' => $platz->status_vor_warenkorb === Sitzplatz::AUS ? Sitzplatz::AUS : 'frei',
                    'warenkorb_user_id' => null,
                    'status_vor_warenkorb' => null,
                ]);
            }

            return $plaetze->count();
        });
    }
}
