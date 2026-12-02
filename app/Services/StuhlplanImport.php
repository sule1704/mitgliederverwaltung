<?php

namespace App\Services;

use App\Models\Prunksitzung;
use App\Models\Sitzplatz;
use App\Support\SpreadsheetReader;
use App\Support\Zusatzplaetze;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Importiert einen Stuhlplan (z. B. Eventfrog-Ticketliste) aus .xlsx oder .ods.
 *
 * Erwartet eine Kopfzeile mit der Spalte "Platz" (Format "Tisch 3, Platz 45") oder getrennten Spalten
 * "Tisch" und "Platz". Optional: "Status", "Kategorie", "Ticket-ID" bzw. "ID". Personenbezogene Spalten
 * (Name, Adresse, ...) werden bewusst nicht gelesen.
 */
class StuhlplanImport
{
    private const CHUNK = 200;

    private const MAX_ERRORS = 10;

    /**
     * @return array{importiert: int, uebersprungen: int, fehler: array<int, string>}
     */
    public function import(Prunksitzung $prunksitzung, string $path, string $extension): array
    {
        $rows = SpreadsheetReader::read($path, $extension);
        [$headerIndex, $columns] = $this->findHeader($rows);

        $plaetze = [];
        $fehler = [];
        $uebersprungen = 0;
        $now = now();

        foreach (array_slice($rows, $headerIndex + 1, null, true) as $index => $row) {
            $zeile = $index + 1;
            $platzText = trim($row[$columns['platz']] ?? '');
            if ($platzText === '') {
                continue;
            }

            $parsed = $this->parseSeat($platzText, isset($columns['tisch']) ? trim($row[$columns['tisch']] ?? '') : null);
            if ($parsed === null) {
                $uebersprungen++;
                $this->addError($fehler, "Zeile {$zeile}: Platz „{$platzText}“ nicht erkannt.");

                continue;
            }

            [$tisch, $platz] = $parsed;
            if (isset($plaetze["{$tisch}-{$platz}"])) {
                $uebersprungen++;
                $this->addError($fehler, "Zeile {$zeile}: Tisch {$tisch}, Platz {$platz} kommt doppelt vor.");

                continue;
            }

            $status = mb_strtolower(trim($row[$columns['status'] ?? -1] ?? ''));
            $kategorie = mb_strtolower(trim($row[$columns['kategorie'] ?? -1] ?? ''));
            $externeId = trim($row[$columns['ticket'] ?? $columns['id'] ?? -1] ?? '');

            $plaetze["{$tisch}-{$platz}"] = [
                'prunksitzung_id' => $prunksitzung->id,
                'tisch' => $tisch,
                'platz' => $platz,
                'status' => $status !== '' ? mb_substr($status, 0, 30) : 'frei',
                // Feste Kategorien: alles Unbekannte oder Leere zählt als "normal".
                'kategorie' => array_key_exists($kategorie, Sitzplatz::KATEGORIEN) ? $kategorie : Sitzplatz::STANDARD_KATEGORIE,
                'externe_id' => $externeId !== '' ? mb_substr($externeId, 0, 50) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($plaetze === []) {
            throw new InvalidArgumentException('In der Datei wurden keine Plätze gefunden.');
        }

        // Zusatzplätze (1A, 17A, ...) gibt es nicht in der Datei, sie werden automatisch ausgeschaltet angelegt.
        $zusatzplaetze = array_map(fn (array $z) => $z + [
            'prunksitzung_id' => $prunksitzung->id,
            'status' => Sitzplatz::AUS,
            'kategorie' => Sitzplatz::STANDARD_KATEGORIE,
            'externe_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], Zusatzplaetze::fuer($plaetze));

        DB::connection('veranstaltungen')->transaction(function () use ($prunksitzung, $plaetze, $zusatzplaetze) {
            $prunksitzung->sitzplaetze()->delete();
            foreach (array_chunk(array_map(fn ($p) => $p + ['zusatz' => ''], array_values($plaetze)), self::CHUNK) as $chunk) {
                $prunksitzung->sitzplaetze()->insert($chunk);
            }
            foreach (array_chunk($zusatzplaetze, self::CHUNK) as $chunk) {
                $prunksitzung->sitzplaetze()->insert($chunk);
            }
        });

        return ['importiert' => count($plaetze), 'uebersprungen' => $uebersprungen, 'fehler' => $fehler];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{0: int, 1: array<string, int>}
     */
    private function findHeader(array $rows): array
    {
        foreach ($rows as $index => $row) {
            $columns = [];
            foreach ($row as $i => $cell) {
                $key = match (mb_strtolower(trim($cell))) {
                    'platz' => 'platz',
                    'tisch' => 'tisch',
                    'status' => 'status',
                    'kategorie' => 'kategorie',
                    'ticket-id' => 'ticket',
                    'id' => 'id',
                    default => null,
                };
                if ($key !== null && ! isset($columns[$key])) {
                    $columns[$key] = $i;
                }
            }
            if (isset($columns['platz'])) {
                return [$index, $columns];
            }
        }

        throw new InvalidArgumentException('Keine Kopfzeile mit der Spalte „Platz“ gefunden.');
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    private function parseSeat(string $platz, ?string $tisch): ?array
    {
        if ($tisch !== null && $tisch !== '') {
            return ctype_digit($tisch) && ctype_digit($platz) ? [(int) $tisch, (int) $platz] : null;
        }

        if (preg_match('/^\s*Tisch\s*(\d+)\s*,\s*Platz\s*(\d+)\s*$/iu', $platz, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }

        return null;
    }

    /**
     * @param  array<int, string>  $fehler
     */
    private function addError(array &$fehler, string $message): void
    {
        if (count($fehler) < self::MAX_ERRORS) {
            $fehler[] = $message;
        }
    }
}
