<?php

namespace App\Support;

use App\Models\Sitzplatz;
use Illuminate\Support\Collection;

/**
 * Stellt die Tischetiketten einer Veranstaltung zusammen: je Tisch zwei Etiketten, Tische aufsteigend.
 */
class Tischetiketten
{
    public const ETIKETTEN_JE_TISCH = 2;

    /*
     * Standard: Avery Zweckform L4737REV (A4, 27 Etiketten, 3 × 9). Maße nach der Etikettendatenbank von LibreOffice
     * (Zweckform 4737): Etikett 63,5 × 29,63 mm, Abstand von Etikett zu Etikett 66,04 mm waagerecht und 29,63 mm
     * senkrecht, Rand links 7,21 mm, Rand oben 15,10 mm.
     */
    public const SPALTEN = 3;

    public const REIHEN = 9;

    public const ETIKETT_BREITE = 63.5;

    public const ETIKETT_HOEHE = 29.63;

    /** Lücke zwischen zwei Spalten (66,04 mm Abstand minus 63,5 mm Breite). */
    public const SPALTENABSTAND = 2.54;

    /** Die Reihen schließen lückenlos aneinander an. */
    public const ZEILENABSTAND = 0.0;

    public const RAND_LINKS = 7.21;

    public const RAND_OBEN = 15.1;

    /**
     * @param  Collection<int, Sitzplatz>  $sitzplaetze
     * @return array<int, array{tisch: int}> je Tisch zwei Etiketten hintereinander, Tische aufsteigend
     */
    public static function fuer(Collection $sitzplaetze): array
    {
        $etiketten = [];

        foreach ($sitzplaetze->pluck('tisch')->unique()->sort()->values() as $tisch) {
            for ($i = 0; $i < self::ETIKETTEN_JE_TISCH; $i++) {
                $etiketten[] = ['tisch' => (int) $tisch];
            }
        }

        return $etiketten;
    }

    /**
     * Die Standardwerte des Etikettenbogens (Zweckform L4737REV) für die Druckseite.
     *
     * @return array{bezeichnung: string, spalten: int, reihen: int, breite: float, hoehe: float, spaltenabstand: float, zeilenabstand: float, rand_links: float, rand_oben: float}
     */
    public static function bogen(): array
    {
        return [
            'bezeichnung' => 'Zweckform L4737REV: 63,5 × 29,6 mm, 3 × 9',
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
