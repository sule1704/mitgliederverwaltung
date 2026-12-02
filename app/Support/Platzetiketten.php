<?php

namespace App\Support;

use App\Models\Sitzplatz;
use Illuminate\Support\Collection;

/**
 * Stellt die Platzetiketten einer Veranstaltung zusammen und verteilt sie auf Etikettenbögen.
 *
 * Reihenfolge: je Tisch zuerst die linke Seite (ungerade Plätze, von vorne nach hinten), dann die rechte Seite
 * (gerade Plätze). Zusatzplätze ("A-Plätze") stehen am Anfang bzw. Ende ihrer Seite und werden nur gedruckt,
 * wenn sie verkauft sind.
 */
class Platzetiketten
{
    /** A4 in Millimetern. */
    public const SEITE_BREITE = 210.0;

    public const SEITE_HOEHE = 297.0;

    public const SPALTEN = 4;

    public const REIHEN = 14;

    public const ETIKETT_BREITE = 45.6;

    /** 14 Reihen müssen auf 297 mm passen, daher höchstens 21,21 mm je Etikett. */
    public const ETIKETT_HOEHE = 21.2;

    /**
     * @param  Collection<int, Sitzplatz>  $sitzplaetze
     * @return array<int, array{tisch: int, platz: string, zusatz: bool}> Etiketten in Druckreihenfolge
     */
    public static function fuer(Collection $sitzplaetze): array
    {
        $etiketten = [];

        foreach ($sitzplaetze->groupBy('tisch')->sortKeys() as $tisch => $plaetze) {
            foreach ([1, 0] as $seite) { // links (ungerade) vor rechts (gerade)
                $dieseSeite = $plaetze->filter(fn (Sitzplatz $p) => $p->platz % 2 === $seite);
                $vorne = $dieseSeite->first(fn (Sitzplatz $p) => $p->zusatz === Zusatzplaetze::VORNE);
                $hinten = $dieseSeite->first(fn (Sitzplatz $p) => $p->zusatz === Zusatzplaetze::HINTEN);

                $reihenfolge = collect([$vorne])
                    ->merge($dieseSeite->filter(fn (Sitzplatz $p) => ! $p->istZusatzplatz())->sortBy('platz'))
                    ->push($hinten)
                    ->filter(fn (?Sitzplatz $p) => $p !== null && (! $p->istZusatzplatz() || $p->status === Sitzplatz::VERKAUFT));

                foreach ($reihenfolge as $platz) {
                    $etiketten[] = ['tisch' => (int) $tisch, 'platz' => $platz->bezeichnung(), 'zusatz' => $platz->istZusatzplatz()];
                }
            }
        }

        return $etiketten;
    }

    /**
     * Verteilt die Etiketten auf Bögen. Die ersten Positionen können übersprungen werden, um einen angebrochenen
     * Bogen weiterzuverwenden (null = leere Stelle).
     *
     * @param  array<int, array{tisch: int, platz: string, zusatz: bool}>  $etiketten
     * @return array<int, array<int, array{tisch: int, platz: string, zusatz: bool}|null>>
     */
    public static function boegen(array $etiketten, int $proBogen, int $ueberspringen = 0): array
    {
        $proBogen = max(1, $proBogen);
        $positionen = array_merge(array_fill(0, max(0, $ueberspringen), null), $etiketten);

        return array_chunk($positionen, $proBogen);
    }

    /**
     * Wie viele Reihen bei der gegebenen Etikettenhöhe und dem oberen Rand auf ein A4-Blatt passen (höchstens REIHEN).
     */
    public static function passendeReihen(float $hoehe, float $randOben): int
    {
        if ($hoehe <= 0) {
            return 0;
        }

        return (int) max(0, min(self::REIHEN, floor((self::SEITE_HOEHE - $randOben + 0.001) / $hoehe)));
    }
}
