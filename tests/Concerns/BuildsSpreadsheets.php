<?php

namespace Tests\Concerns;

use ZipArchive;

trait BuildsSpreadsheets
{
    /** @var array<int, string> */
    private array $spreadsheetFiles = [];

    protected function tearDownSpreadsheets(): void
    {
        array_map('unlink', array_filter($this->spreadsheetFiles, 'file_exists'));
        $this->spreadsheetFiles = [];
    }

    /**
     * @param  array<int, array<int, string|int|null>>  $rows
     */
    protected function xlsx(array $rows): string
    {
        $strings = [];
        $sheet = '';
        foreach ($rows as $r => $row) {
            $sheet .= '<row r="'.($r + 1).'">';
            foreach ($row as $c => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $ref = chr(65 + $c).($r + 1);
                if (is_int($value)) {
                    $sheet .= "<c r=\"$ref\"><v>$value</v></c>";
                } else {
                    $strings[] = $value;
                    $sheet .= "<c r=\"$ref\" t=\"s\"><v>".(count($strings) - 1).'</v></c>';
                }
            }
            $sheet .= '</row>';
        }

        $shared = '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .implode('', array_map(fn ($s) => '<si><t>'.htmlspecialchars($s).'</t></si>', $strings)).'</sst>';

        $path = $this->tempFile('xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Tickets" sheetId="1" r:id="rId7"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId7" Type="worksheet" Target="worksheets/data.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/data.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheet.'</sheetData></worksheet>');
        $zip->addFromString('xl/sharedStrings.xml', $shared);
        $zip->close();

        return $path;
    }

    /**
     * @param  array<int, array<int, string|int|null>>  $rows
     * @param  int  $emptyRowsRepeated  Anzahl wiederholter Leerzeilen am Ende (wie LibreOffice sie schreibt)
     */
    protected function ods(array $rows, int $emptyRowsRepeated = 0): string
    {
        $body = '';
        foreach ($rows as $row) {
            $body .= '<table:table-row>';
            foreach ($row as $value) {
                $body .= match (true) {
                    $value === null || $value === '' => '<table:table-cell/>',
                    is_int($value) => "<table:table-cell office:value-type=\"float\" office:value=\"$value\"><text:p>$value</text:p></table:table-cell>",
                    default => '<table:table-cell office:value-type="string"><text:p>'.htmlspecialchars($value).'</text:p></table:table-cell>',
                };
            }
            $body .= '</table:table-row>';
        }
        if ($emptyRowsRepeated > 0) {
            $body .= '<table:table-row table:number-rows-repeated="'.$emptyRowsRepeated.'"><table:table-cell table:number-columns-repeated="1024"/></table:table-row>';
        }

        $path = $this->tempFile('ods');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('mimetype', 'application/vnd.oasis.opendocument.spreadsheet');
        $zip->addFromString('content.xml', '<?xml version="1.0"?><office:document-content xmlns:office="urn:oasis:names:tc:opendocument:xmlns:office:1.0" xmlns:table="urn:oasis:names:tc:opendocument:xmlns:table:1.0" xmlns:text="urn:oasis:names:tc:opendocument:xmlns:text:1.0"><office:body><office:spreadsheet><table:table table:name="Tickets">'.$body.'</table:table></office:spreadsheet></office:body></office:document-content>');
        $zip->close();

        return $path;
    }

    private function tempFile(string $extension): string
    {
        $path = sys_get_temp_dir().'/sheet-'.uniqid().'.'.$extension;
        $this->spreadsheetFiles[] = $path;

        return $path;
    }
}
