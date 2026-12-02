<?php

namespace App\Support;

/**
 * Berechnet die möglichen Zusatzplätze ("A-Plätze") an den Tischenden.
 *
 * Pro Tisch und Seite (ungerade = links, gerade = rechts) gibt es einen Platz vor dem ersten Sitz (z. B. 1A, 2A)
 * und einen hinter dem letzten Sitz (z. B. 17A, 18A). Auf jeder Seite darf nur einer davon eingeschaltet sein.
 */
class Zusatzplaetze
{
    public const VORNE = 'vorne';

    public const HINTEN = 'hinten';

    /**
     * @param  iterable<array{tisch: int, platz: int}>  $plaetze  reguläre Plätze (ohne Zusatzplätze)
     * @return array<int, array{tisch: int, platz: int, zusatz: string}>
     */
    public static function fuer(iterable $plaetze): array
    {
        $proTischUndSeite = [];
        foreach ($plaetze as $p) {
            $proTischUndSeite[$p['tisch']][$p['platz'] % 2][] = $p['platz'];
        }

        $zusatzplaetze = [];
        ksort($proTischUndSeite);
        foreach ($proTischUndSeite as $tisch => $seiten) {
            ksort($seiten);
            foreach ([1, 0] as $seite) { // erst links (ungerade), dann rechts (gerade)
                if (empty($seiten[$seite])) {
                    continue;
                }
                $zusatzplaetze[] = ['tisch' => $tisch, 'platz' => min($seiten[$seite]), 'zusatz' => self::VORNE];
                $zusatzplaetze[] = ['tisch' => $tisch, 'platz' => max($seiten[$seite]), 'zusatz' => self::HINTEN];
            }
        }

        return $zusatzplaetze;
    }

    /**
     * Seite eines Platzes am Tisch: "links" (ungerade Nummer) oder "rechts" (gerade).
     */
    public static function seite(int $platz): string
    {
        return $platz % 2 === 1 ? 'links' : 'rechts';
    }
}
