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

    /*
     * Standard: Avery Zweckform L4736REV (A4, 48 Etiketten, 4 × 12). Maße nach der Etikettendatenbank von LibreOffice
     * (Zweckform 4736): Etikett 45,72 × 21,17 mm, Abstand von Etikett zu Etikett 48,26 mm waagerecht und 21,17 mm
     * senkrecht, Rand links 9,75 mm, Rand oben 21,41 mm.
     */
    public const SPALTEN = 4;

    public const REIHEN = 12;

    public const ETIKETT_BREITE = 45.72;

    public const ETIKETT_HOEHE = 21.17;

    /** Lücke zwischen zwei Spalten (48,26 mm Abstand minus 45,72 mm Breite). */
    public const SPALTENABSTAND = 2.54;

    /** Lücke zwischen zwei Reihen (die Reihen schließen lückenlos aneinander an). */
    public const ZEILENABSTAND = 0.0;

    public const RAND_LINKS = 9.75;

    public const RAND_OBEN = 21.41;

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
     * Wie viele Reihen bei der gegebenen Etikettenhöhe, dem Zeilenabstand und dem oberen Rand auf ein A4-Blatt passen
     * (höchstens REIHEN).
     */
    public static function passendeReihen(float $hoehe, float $zeilenabstand, float $randOben, int $maxReihen = self::REIHEN): int
    {
        if ($hoehe <= 0) {
            return 0;
        }

        $reihen = floor((self::SEITE_HOEHE - $randOben + $zeilenabstand + 0.001) / ($hoehe + $zeilenabstand));

        return (int) max(0, min($maxReihen, $reihen));
    }

    /**
     * Passen die Spalten mit Breite, Abstand und linkem Rand in die A4-Breite?
     */
    public static function passtInDieBreite(float $breite, float $spaltenabstand, float $randLinks, int $spalten = self::SPALTEN): bool
    {
        return $randLinks + $spalten * $breite + ($spalten - 1) * $spaltenabstand <= self::SEITE_BREITE + 0.001;
    }

    /**
     * Die Standardwerte des Etikettenbogens (Zweckform L4736REV) für die Druckseite.
     *
     * @return array{bezeichnung: string, spalten: int, reihen: int, breite: float, hoehe: float, spaltenabstand: float, zeilenabstand: float, rand_links: float, rand_oben: float}
     */
    public static function bogen(): array
    {
        return [
            'bezeichnung' => 'Zweckform L4736REV: 45,7 × 21,2 mm, 4 × 12',
            'spalten' => self::SPALTEN,
            'reihen' => self::REIHEN,
            'breite' => self::ETIKETT_BREITE,
            'hoehe' => self::ETIKETT_HOEHE,
            'spaltenabstand' => self::SPALTENABSTAND,
            'zeilenabstand' => self::ZEILENABSTAND,
            'rand_links' => self::RAND_LINKS,
            'rand_oben' => self::RAND_OBEN,
        ];
    }
}
