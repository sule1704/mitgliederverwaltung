<?php

namespace Tests\Unit;

use App\Support\SpreadsheetReader;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Concerns\BuildsSpreadsheets;

class SpreadsheetReaderTest extends TestCase
{
    use BuildsSpreadsheets;

    protected function tearDown(): void
    {
        $this->tearDownSpreadsheets();

        parent::tearDown();
    }

    public function test_it_reads_xlsx_with_shared_strings_numbers_and_gaps(): void
    {
        $path = $this->xlsx([
            ['Titel'],
            [],
            ['ID', null, 'Platz', 'Status'],
            [1, null, 'Tisch 1, Platz 2', 'frei'],
        ]);

        $rows = SpreadsheetReader::read($path, 'xlsx');

        $this->assertSame([
            ['Titel'],
            ['ID', '', 'Platz', 'Status'],
            ['1', '', 'Tisch 1, Platz 2', 'frei'],
        ], $rows);
    }

    public function test_it_reads_ods_and_ignores_repeated_empty_rows(): void
    {
        $path = $this->ods([
            ['ID', 'Platz'],
            [1, 'Tisch 1, Platz 2'],
            [2, 'Ümlaut & <Sonder>'],
        ], emptyRowsRepeated: 1048000);

        $rows = SpreadsheetReader::read($path, 'ods');

        $this->assertSame([['ID', 'Platz'], ['1', 'Tisch 1, Platz 2'], ['2', 'Ümlaut & <Sonder>']], $rows);
    }

    public function test_it_rejects_files_that_are_not_zip_archives(): void
    {
        $path = sys_get_temp_dir().'/not-a-sheet-'.uniqid().'.xlsx';
        file_put_contents($path, 'plain text');

        try {
            $this->expectException(InvalidArgumentException::class);
            SpreadsheetReader::read($path, 'xlsx');
        } finally {
            unlink($path);
        }
    }

    public function test_it_rejects_unsupported_extensions(): void
    {
        $path = $this->xlsx([['a']]);

        $this->expectException(InvalidArgumentException::class);
        SpreadsheetReader::read($path, 'csv');
    }
}
