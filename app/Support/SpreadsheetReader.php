<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;
use ZipArchive;

/**
 * Minimaler Leser für das erste Tabellenblatt von .xlsx- und .ods-Dateien (ohne zusätzliche Abhängigkeit).
 */
class SpreadsheetReader
{
    private const MAX_UNCOMPRESSED_BYTES = 50 * 1024 * 1024;

    private const MAX_COLUMNS = 200;

    /**
     * @return array<int, array<int, string>> Zeilen mit Zellwerten als Text; komplett leere Zeilen entfallen.
     */
    public static function read(string $path, string $extension): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('Die Datei ist keine gültige Tabellendatei.');
        }

        try {
            self::guardSize($zip);

            return match (strtolower($extension)) {
                'xlsx' => self::readXlsx($zip),
                'ods' => self::readOds($zip),
                default => throw new InvalidArgumentException('Nur .xlsx und .ods werden unterstützt.'),
            };
        } finally {
            $zip->close();
        }
    }

    private static function guardSize(ZipArchive $zip): void
    {
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $total += $zip->statIndex($i)['size'] ?? 0;
        }
        if ($total > self::MAX_UNCOMPRESSED_BYTES) {
            throw new InvalidArgumentException('Die Datei ist zu groß.');
        }
    }

    private static function dom(ZipArchive $zip, string $name): ?DOMDocument
    {
        $xml = $zip->getFromName($name);
        if ($xml === false) {
            return null;
        }

        $dom = new DOMDocument;
        if (! @$dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new InvalidArgumentException('Die Datei ist beschädigt.');
        }

        return $dom;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readXlsx(ZipArchive $zip): array
    {
        $shared = [];
        if ($dom = self::dom($zip, 'xl/sharedStrings.xml')) {
            foreach ((new DOMXPath($dom))->query("//*[local-name()='si']") as $si) {
                $text = '';
                foreach ((new DOMXPath($dom))->query(".//*[local-name()='t']", $si) as $t) {
                    $text .= $t->textContent;
                }
                $shared[] = $text;
            }
        }

        $sheet = self::dom($zip, self::firstSheetPath($zip));
        if (! $sheet) {
            throw new InvalidArgumentException('Das Tabellenblatt wurde nicht gefunden.');
        }

        $xp = new DOMXPath($sheet);
        $rows = [];
        foreach ($xp->query("//*[local-name()='sheetData']/*[local-name()='row']") as $rowNode) {
            $cells = [];
            foreach ($xp->query("./*[local-name()='c']", $rowNode) as $c) {
                /** @var DOMElement $c */
                $column = self::columnIndex($c->getAttribute('r'), count($cells));
                if ($column >= self::MAX_COLUMNS) {
                    continue;
                }
                $type = $c->getAttribute('t');
                $v = $xp->query("./*[local-name()='v']", $c)->item(0)?->textContent ?? '';
                $value = match ($type) {
                    's' => $shared[(int) $v] ?? '',
                    'inlineStr' => $xp->query(".//*[local-name()='t']", $c)->item(0)?->textContent ?? '',
                    default => $v,
                };
                $cells[$column] = trim($value);
            }
            self::pushRow($rows, $cells);
        }

        return $rows;
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = self::dom($zip, 'xl/workbook.xml');
        $rels = self::dom($zip, 'xl/_rels/workbook.xml.rels');
        if ($workbook && $rels) {
            $sheet = (new DOMXPath($workbook))->query("//*[local-name()='sheet']")->item(0);
            $rid = $sheet?->attributes?->getNamedItemNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id')?->nodeValue;
            foreach ((new DOMXPath($rels))->query("//*[local-name()='Relationship']") as $rel) {
                /** @var DOMElement $rel */
                if ($rid && $rel->getAttribute('Id') === $rid) {
                    $target = ltrim($rel->getAttribute('Target'), '/');

                    return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function columnIndex(string $reference, int $fallback): int
    {
        if (! preg_match('/^([A-Z]+)/i', $reference, $m)) {
            return $fallback;
        }
        $index = 0;
        foreach (str_split(strtoupper($m[1])) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return $index - 1;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readOds(ZipArchive $zip): array
    {
        $dom = self::dom($zip, 'content.xml');
        if (! $dom) {
            throw new InvalidArgumentException('Das Tabellenblatt wurde nicht gefunden.');
        }

        $table = $dom->getElementsByTagNameNS('urn:oasis:names:tc:opendocument:xmlns:table:1.0', 'table')->item(0);
        $rows = [];
        if (! $table) {
            return $rows;
        }

        $tableNs = 'urn:oasis:names:tc:opendocument:xmlns:table:1.0';
        $textNs = 'urn:oasis:names:tc:opendocument:xmlns:text:1.0';
        $officeNs = 'urn:oasis:names:tc:opendocument:xmlns:office:1.0';

        foreach ($table->getElementsByTagNameNS($tableNs, 'table-row') as $rowNode) {
            $cells = [];
            foreach ($rowNode->childNodes as $c) {
                if (! $c instanceof DOMElement || ! in_array($c->localName, ['table-cell', 'covered-table-cell'], true)) {
                    continue;
                }
                $repeat = max(1, (int) $c->getAttributeNS($tableNs, 'number-columns-repeated'));
                $paragraphs = [];
                foreach ($c->getElementsByTagNameNS($textNs, 'p') as $p) {
                    $paragraphs[] = $p->textContent;
                }
                $value = trim(implode("\n", $paragraphs));
                if ($value === '' && $c->hasAttributeNS($officeNs, 'value')) {
                    $value = $c->getAttributeNS($officeNs, 'value');
                }
                for ($i = 0; $i < $repeat && count($cells) < self::MAX_COLUMNS; $i++) {
                    $cells[] = $value;
                }
            }

            $rowRepeat = min(max(1, (int) $rowNode->getAttributeNS($tableNs, 'number-rows-repeated')), 1000);
            if (array_filter($cells, fn ($v) => $v !== '') === []) {
                continue;
            }
            for ($i = 0; $i < $rowRepeat; $i++) {
                self::pushRow($rows, $cells);
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, string>  $cells
     */
    private static function pushRow(array &$rows, array $cells): void
    {
        if ($cells === [] || array_filter($cells, fn ($v) => $v !== '') === []) {
            return;
        }

        $dense = [];
        for ($i = 0, $max = max(array_keys($cells)); $i <= $max; $i++) {
            $dense[] = $cells[$i] ?? '';
        }
        $rows[] = $dense;
    }
}
