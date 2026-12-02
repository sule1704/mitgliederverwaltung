<?php

namespace App\Support;

use App\Models\Sitzplatz;
use Illuminate\Support\Collection;

/**
 * Ordnet Sitzplätze für die Anzeige: Tische als senkrechte Balken, ungerade Plätze links, gerade rechts,
 * jeweils von vorne (oben) nach hinten (unten). Die kleinste Nummer sitzt damit links vorne am Tisch. Tische werden gemäß Saalaufteilung ("3,4/2,4/3,4" = Reihen/Blöcke) angeordnet,
 * in jedem Block rechtsbündig. Ohne eigene Aufteilung gilt die Standard-Aufteilung der Halle.
 */
class Saalplan
{
    /**
     * Standard-Saalaufteilung der Gemeinschaftshalle: drei Reihen mit je zwei Blöcken (3+4, 2+4, 3+4 Tische).
     */
    public const STANDARD_AUFTEILUNG = '3,4/2,4/3,4';

    public const STANDARD_TISCHE_PRO_REIHE = 7;

    /**
     * @param  Collection<int, Sitzplatz>  $sitzplaetze
     * @return array<int, array<int, array<int, array<string, mixed>>>> Reihen => Blöcke => Tische (mit links/rechts und den Zusatzplätzen)
     */
    public static function aufbauen(Collection $sitzplaetze, ?string $aufteilung): array
    {
        $tische = $sitzplaetze->groupBy('tisch')->sortKeys()->map(function (Collection $plaetze, $nummer) {
            $regulaer = $plaetze->filter(fn ($p) => ! $p->istZusatzplatz());
            $zusatz = $plaetze->filter(fn ($p) => $p->istZusatzplatz());
            $zusatzplatz = fn (string $seite, string $position) => $zusatz->first(
                fn ($p) => Zusatzplaetze::seite($p->platz) === $seite && $p->zusatz === $position,
            );

            return [
                'nummer' => (int) $nummer,
                'links' => $regulaer->filter(fn ($p) => $p->platz % 2 === 1)->sortBy('platz')->values(),
                'rechts' => $regulaer->filter(fn ($p) => $p->platz % 2 === 0)->sortBy('platz')->values(),
                'links_vorne' => $zusatzplatz('links', Zusatzplaetze::VORNE),
                'links_hinten' => $zusatzplatz('links', Zusatzplaetze::HINTEN),
                'rechts_vorne' => $zusatzplatz('rechts', Zusatzplaetze::VORNE),
                'rechts_hinten' => $zusatzplatz('rechts', Zusatzplaetze::HINTEN),
            ];
        })->values();

        $reihen = [];
        foreach (self::parseAufteilung($aufteilung) as $blockGroessen) {
            $reihe = [];
            foreach ($blockGroessen as $groesse) {
                if ($tische->isEmpty()) {
                    break;
                }
                $reihe[] = $tische->splice(0, $groesse)->all();
            }
            if ($reihe !== []) {
                $reihen[] = $reihe;
            }
            if ($tische->isEmpty()) {
                break;
            }
        }

        foreach ($tische->chunk(self::STANDARD_TISCHE_PRO_REIHE) as $rest) {
            $reihen[] = [$rest->all()];
        }

        return $reihen;
    }

    /**
     * @return array<int, array<int, int>>
     */
    public static function parseAufteilung(?string $aufteilung): array
    {
        if ($aufteilung === null || ! preg_match('/^\d+(,\d+)*(\/\d+(,\d+)*)*$/', trim($aufteilung))) {
            $aufteilung = self::STANDARD_AUFTEILUNG;
        }

        return array_map(
            fn (string $reihe) => array_values(array_filter(array_map('intval', explode(',', $reihe)))),
            explode('/', trim($aufteilung)),
        );
    }

    /**
     * Größte Tischzahl je Block-Position über alle Reihen. Damit lassen sich kleinere Blöcke rechtsbündig
     * auffüllen, sodass Tische untereinander in einer Linie stehen.
     *
     * @param  array<int, array<int, array<int, mixed>>>  $reihen
     * @return array<int, int>
     */
    public static function blockBreiten(array $reihen): array
    {
        $breiten = [];
        foreach ($reihen as $reihe) {
            foreach ($reihe as $index => $block) {
                $breiten[$index] = max($breiten[$index] ?? 0, count($block));
            }
        }

        return $breiten;
    }
}
