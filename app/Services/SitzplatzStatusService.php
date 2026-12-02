<?php

namespace App\Services;

use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Support\Zusatzplaetze;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Setzt den Status ausgewählter Plätze und achtet dabei auf die Regeln für Zusatzplätze ("A-Plätze"):
 * - Nur Zusatzplätze können "aus" (rot) sein.
 * - Pro Tisch und Seite darf höchstens ein Zusatzplatz eingeschaltet sein (1A und 18A ja, 1A und 17A nein).
 * - Plätze einer abgeschlossenen Bestellung sind gesperrt, bis die Bestellung storniert wird.
 * - "Verkauft" legt die Plätze in den Warenkorb des Benutzers (Checkout über WarenkorbService); bereits verkaufte
 *   Plätze und Plätze im Warenkorb eines anderen Benutzers lassen sich nicht ändern.
 * Bei einem Regelverstoß wird nichts geändert.
 */
class SitzplatzStatusService
{
    /**
     * @param  array<int, int|string>  $ids
     * @return array{geaendert: int, fehler: array<int, string>}
     */
    public function setzen(Prunksitzung $prunksitzung, array $ids, string $status, int $userId, string $kategorie = Sitzplatz::STANDARD_KATEGORIE): array
    {
        // Nur Plätze dieser Veranstaltung; fremde IDs werden ignoriert.
        $plaetze = $prunksitzung->sitzplaetze()->whereIn('id', $ids)->get();

        $fehler = array_merge(
            $this->pruefeWarenkorb($plaetze, $status, $userId),
            $status === Sitzplatz::AUS ? $this->pruefeAusschalten($plaetze) : $this->pruefeEinschalten($prunksitzung, $plaetze),
        );

        if ($fehler !== []) {
            return ['geaendert' => 0, 'fehler' => $fehler];
        }

        return [
            'geaendert' => $status === Sitzplatz::VERKAUFT
                ? $this->inDenWarenkorb($plaetze, $userId, $kategorie)
                : $this->statusSetzen($prunksitzung, $plaetze, $status),
            'fehler' => [],
        ];
    }

    /**
     * @param  Collection<int, Sitzplatz>  $plaetze
     */
    private function statusSetzen(Prunksitzung $prunksitzung, Collection $plaetze, string $status): int
    {
        // Ein Platz, der manuell auf einen anderen Status gesetzt wird, verlässt den eigenen Warenkorb.
        return $prunksitzung->sitzplaetze()
            ->whereIn('id', $plaetze->pluck('id'))
            ->update([
                'status' => $status,
                'warenkorb_user_id' => null,
                'status_vor_warenkorb' => null,
                'updated_at' => now(),
            ]);
    }

    /**
     * Legt die Plätze mit der gewählten Ticketkategorie in den Warenkorb. Plätze, die schon im eigenen Warenkorb
     * liegen, behalten ihre Stellung, bekommen aber die neue Kategorie.
     *
     * @param  Collection<int, Sitzplatz>  $plaetze
     * @return int Anzahl der neu in den Warenkorb gelegten Plätze
     */
    private function inDenWarenkorb(Collection $plaetze, int $userId, string $kategorie): int
    {
        $neu = 0;

        DB::connection('veranstaltungen')->transaction(function () use ($plaetze, $userId, $kategorie, &$neu) {
            foreach ($plaetze as $platz) {
                if ($platz->warenkorb_user_id === $userId) {
                    $platz->update(['kategorie' => $kategorie]);

                    continue;
                }

                $platz->update([
                    'status' => Sitzplatz::VERKAUFT,
                    'kategorie' => $kategorie,
                    'warenkorb_user_id' => $userId,
                    'status_vor_warenkorb' => $platz->status,
                ]);
                $neu++;
            }
        });

        return $neu;
    }

    /**
     * @param  Collection<int, Sitzplatz>  $plaetze
     * @return array<int, string>
     */
    private function pruefeWarenkorb(Collection $plaetze, string $status, int $userId): array
    {
        $fehler = [];

        $fremd = $plaetze->filter(fn (Sitzplatz $p) => $p->imWarenkorb() && $p->warenkorb_user_id !== $userId);
        if ($fremd->isNotEmpty()) {
            $fehler[] = 'Im Warenkorb eines anderen Benutzers und daher nicht änderbar: '.$fremd->map->langeBezeichnung()->implode('; ').'.';
        }

        $bestellt = $plaetze->filter(fn (Sitzplatz $p) => $p->bestellung_id !== null);
        if ($bestellt->isNotEmpty()) {
            $fehler[] = 'Gehört zu einer abgeschlossenen Bestellung (zum Freigeben die Bestellung stornieren): '
                .$bestellt->map->langeBezeichnung()->implode('; ').'.';
        }

        if ($status === Sitzplatz::VERKAUFT) {
            $verkauft = $plaetze->filter(fn (Sitzplatz $p) => $p->status === Sitzplatz::VERKAUFT && ! $p->imWarenkorb() && $p->bestellung_id === null);
            if ($verkauft->isNotEmpty()) {
                $fehler[] = 'Bereits verkauft: '.$verkauft->map->langeBezeichnung()->implode('; ').'.';
            }
        }

        return $fehler;
    }

    /**
     * @param  Collection<int, Sitzplatz>  $plaetze
     * @return array<int, string>
     */
    private function pruefeAusschalten($plaetze): array
    {
        $regulaere = $plaetze->reject(fn (Sitzplatz $p) => $p->istZusatzplatz());

        return $regulaere->isEmpty() ? [] : [
            'Nur Zusatzplätze (z. B. 1A) können ausgeschaltet werden, nicht reguläre Plätze (Tisch '
            .$regulaere->pluck('tisch')->unique()->sort()->implode(', ').').',
        ];
    }

    /**
     * @param  Collection<int, Sitzplatz>  $plaetze
     * @return array<int, string>
     */
    private function pruefeEinschalten(Prunksitzung $prunksitzung, $plaetze): array
    {
        $einzuschalten = $plaetze->filter(fn (Sitzplatz $p) => $p->istZusatzplatz() && $p->istAus());
        $fehler = [];

        foreach ($einzuschalten->groupBy(fn (Sitzplatz $p) => $p->tisch.'|'.Zusatzplaetze::seite($p->platz)) as $gruppe) {
            $tisch = $gruppe->first()->tisch;
            $seite = Zusatzplaetze::seite($gruppe->first()->platz);

            if ($gruppe->count() > 1) {
                $fehler[] = "Tisch {$tisch}, Seite {$seite}: {$gruppe->map->bezeichnung()->sort()->implode(' und ')} "
                    .'können nicht gleichzeitig eingeschaltet werden (nur ein Zusatzplatz pro Seite).';

                continue;
            }

            $bereitsAn = $prunksitzung->sitzplaetze()
                ->where('tisch', $tisch)
                ->where('zusatz', '!=', '')
                ->where('status', '!=', Sitzplatz::AUS)
                ->whereNotIn('id', $plaetze->pluck('id'))
                ->get()
                ->first(fn (Sitzplatz $p) => Zusatzplaetze::seite($p->platz) === $seite);

            if ($bereitsAn) {
                $fehler[] = "Tisch {$tisch}, Seite {$seite}: {$bereitsAn->bezeichnung()} ist bereits eingeschaltet, "
                    ."{$gruppe->first()->bezeichnung()} kann nicht zusätzlich eingeschaltet werden.";
            }
        }

        return $fehler;
    }
}
