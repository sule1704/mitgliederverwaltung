<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('jverein:import {dir : Verzeichnis mit den CSV-Dateien aus tools/export-jverein.sh} {--fresh : Vorhandene Mitglieder vorher löschen}')]
#[Description('Importiert Mitglieder, Beitragsgruppen, Adresstypen, Eigenschaften und Zusatzfelder aus dem JVerein-Export')]
class ImportJverein extends Command
{
    private const CHUNK = 200;

    /**
     * Reihenfolge ist wichtig (Fremdschlüssel). "required" = Datei muss vorhanden sein.
     * "bools" = Spalte => Wert für NULL; "mode" = upsert (mit ID) oder ignore (Pivot ohne ID).
     *
     * @var array<int, array<string, mixed>>
     */
    private const FILES = [
        ['file' => 'adresstyp', 'table' => 'adresstypen', 'required' => true],
        ['file' => 'beitragsgruppe', 'table' => 'beitragsgruppen', 'required' => true],
        ['file' => 'eigenschaftgruppe', 'table' => 'eigenschaftgruppen', 'required' => false, 'bools' => ['pflicht' => 0, 'max1' => 0]],
        ['file' => 'eigenschaft', 'table' => 'eigenschaften', 'required' => false],
        ['file' => 'felddefinition', 'table' => 'zusatzfelder', 'required' => false],
        ['file' => 'mitglied', 'table' => 'mitglieder', 'required' => true],
        ['file' => 'eigenschaften', 'table' => 'eigenschaft_mitglied', 'required' => false, 'mode' => 'ignore'],
        ['file' => 'zusatzfelder', 'table' => 'zusatzfeld_werte', 'required' => false, 'bools' => ['feldjanein' => null]],
    ];

    public function handle(): int
    {
        $dir = rtrim((string) $this->argument('dir'), '/');
        foreach (self::FILES as $spec) {
            if ($spec['required'] && ! is_file("$dir/{$spec['file']}.csv")) {
                $this->error("Datei fehlt: $dir/{$spec['file']}.csv");

                return self::FAILURE;
            }
        }

        if (DB::table('mitglieder')->exists() && ! $this->option('fresh')) {
            $this->error('Es sind bereits Mitglieder vorhanden. Mit --fresh werden sie vor dem Import gelöscht.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($dir) {
            if ($this->option('fresh')) {
                DB::table('eigenschaft_mitglied')->delete();
                DB::table('zusatzfeld_werte')->delete();
                DB::table('mitglieder')->delete();
            }

            foreach (self::FILES as $spec) {
                $path = "$dir/{$spec['file']}.csv";
                if (! is_file($path)) {
                    $this->warn("{$spec['file']}.csv nicht vorhanden, übersprungen.");

                    continue;
                }
                $this->info("{$spec['table']}: ".$this->import($path, $spec));
            }
        });

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function import(string $file, array $spec): int
    {
        $handle = fopen($file, 'r');
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), fgetcsv($handle, 0, ';', '"', '') ?: []);
        $withTimestamps = ($spec['mode'] ?? 'upsert') === 'upsert';
        $now = now();
        $rows = [];
        $total = 0;

        while (($line = fgetcsv($handle, 0, ';', '"', '')) !== false) {
            if ($line === [null]) {
                continue;
            }
            $row = array_combine($header, array_pad($line, count($header), null));
            $row = array_map(fn ($value) => $value === '' ? null : $value, $row);

            foreach ($spec['bools'] ?? [] as $column => $nullValue) {
                $row[$column] = match (strtoupper((string) ($row[$column] ?? ''))) {
                    'TRUE', '1' => 1,
                    'FALSE', '0' => 0,
                    default => $nullValue,
                };
            }
            if ($spec['table'] === 'mitglieder') {
                $row['personenart'] ??= 'n';
                foreach (['name', 'strasse', 'plz', 'ort'] as $required) {
                    $row[$required] ??= '';
                }
            }

            $rows[] = $withTimestamps ? $row + ['created_at' => $now, 'updated_at' => $now] : $row;

            if (count($rows) === self::CHUNK) {
                $total += $this->flush($spec['table'], $rows, $header, $withTimestamps);
                $rows = [];
            }
        }
        fclose($handle);

        return $total + $this->flush($spec['table'], $rows, $header, $withTimestamps);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $header
     */
    private function flush(string $table, array $rows, array $header, bool $upsert): int
    {
        if ($rows === []) {
            return 0;
        }

        if ($upsert) {
            DB::table($table)->upsert($rows, ['id'], array_merge(array_values(array_diff($header, ['id'])), ['updated_at']));
        } else {
            DB::table($table)->insertOrIgnore($rows);
        }

        return count($rows);
    }
}
