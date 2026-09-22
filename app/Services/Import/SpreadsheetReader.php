<?php

namespace App\Services\Import;

use Generator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Row;
use SplFileObject;

/**
 * Reads CSV/XLSX import files without ever loading the whole file into
 * memory:
 *
 * - CSV: `SplFileObject` in CSV mode is read one line at a time by the OS
 *   file handle; `rows()` is a generator, so a chunk of rows is only ever
 *   materialized as an array by the caller (RowValidator/ProcessDataImport),
 *   never the full file.
 * - XLSX: PhpSpreadsheet has no true streaming reader, so large-file
 *   support is implemented by re-loading the workbook once per row-range
 *   chunk with a restrictive `ChunkReadFilter` (only that range's cells are
 *   populated in memory), then disconnecting the worksheet before moving to
 *   the next chunk. `listWorksheetInfo()` is used first to get the total
 *   row count cheaply (dimensions only, no cell data).
 */
class SpreadsheetReader
{
    private const CHUNK_SIZE = 500;

    /**
     * Peek the header row and the first `$previewCount` data rows, for the
     * mapping screen. Cheap regardless of file size (bounded read).
     *
     * @return array{headers: array<int, mixed>, rows: array<int, array<int, mixed>>}
     */
    public function headerAndPreview(string $absolutePath, int $previewCount = 10): array
    {
        return $this->isCsv($absolutePath)
            ? $this->csvHeaderAndPreview($absolutePath, $previewCount)
            : $this->xlsxHeaderAndPreview($absolutePath, $previewCount);
    }

    /**
     * Lazily iterate every data row (header excluded) as [lineNumber => cells].
     * lineNumber matches the file's own row numbering (header = line 1) so
     * validation messages ("Ligne 14 : ...") point at the right row.
     *
     * @return Generator<int, array<int, mixed>>
     */
    public function rows(string $absolutePath): Generator
    {
        yield from $this->isCsv($absolutePath)
            ? $this->csvRows($absolutePath)
            : $this->xlsxRows($absolutePath);
    }

    private function isCsv(string $path): bool
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'csv';
    }

    /**
     * @return array{headers: array<int, mixed>, rows: array<int, array<int, mixed>>}
     */
    private function csvHeaderAndPreview(string $path, int $previewCount): array
    {
        $file = $this->openCsv($path);
        $headers = $this->readCsvLine($file);
        $rows = [];

        while (! $file->eof() && count($rows) < $previewCount) {
            $row = $this->readCsvLine($file);
            if ($row === null) {
                continue;
            }
            $rows[] = $row;
        }

        return ['headers' => $headers ?? [], 'rows' => $rows];
    }

    /**
     * @return Generator<int, array<int, mixed>>
     */
    private function csvRows(string $path): Generator
    {
        $file = $this->openCsv($path);
        $this->readCsvLine($file); // discard header
        $lineNumber = 1;

        while (! $file->eof()) {
            $row = $this->readCsvLine($file);
            $lineNumber++;
            if ($row === null) {
                continue;
            }
            yield $lineNumber => $row;
        }
    }

    private function openCsv(string $path): SplFileObject
    {
        $file = new SplFileObject($path, 'r');
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl($this->sniffDelimiter($path));

        return $file;
    }

    /**
     * French-locale Excel exports CSV with ";" (since "," is the decimal
     * separator); plain CSV uses ",". Sniff whichever appears more often in
     * the first line rather than assuming one or the other.
     */
    private function sniffDelimiter(string $path): string
    {
        $handle = fopen($path, 'r');
        $firstLine = $handle ? (fgets($handle) ?: '') : '';
        if ($handle) {
            fclose($handle);
        }

        return substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
    }

    /**
     * @return array<int, mixed>|null
     */
    private function readCsvLine(SplFileObject $file): ?array
    {
        $row = $file->fgetcsv();

        if ($row === false || $row === null || $row === [null]) {
            return null;
        }

        // A one-column file parsed with the wrong delimiter comes back as a
        // single imploded field; fall back to a comma split in that case.
        if (count($row) === 1 && str_contains((string) $row[0], ',')) {
            $row = str_getcsv((string) $row[0]);
        }

        return array_map(static fn ($cell) => is_string($cell) ? trim($cell, " \t\n\r\0\x0B\xEF\xBB\xBF") : $cell, $row);
    }

    /**
     * @return array{headers: array<int, mixed>, rows: array<int, array<int, mixed>>}
     */
    private function xlsxHeaderAndPreview(string $path, int $previewCount): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $reader->setReadFilter(new ChunkReadFilter(1, $previewCount + 1));

        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [];
        $rows = [];

        foreach ($sheet->getRowIterator(1, $previewCount + 1) as $row) {
            $cells = $this->rowToArray($row);
            if ($row->getRowIndex() === 1) {
                $headers = $cells;
            } else {
                $rows[] = $cells;
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * @return Generator<int, array<int, mixed>>
     */
    private function xlsxRows(string $path): Generator
    {
        $infoReader = IOFactory::createReaderForFile($path);
        $sheetsInfo = $infoReader->listWorksheetInfo($path);
        $totalRows = (int) ($sheetsInfo[0]['totalRows'] ?? 0);

        for ($start = 2; $start <= $totalRows; $start += self::CHUNK_SIZE) {
            $end = min($start + self::CHUNK_SIZE - 1, $totalRows);

            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $reader->setReadFilter(new ChunkReadFilter($start, $end));

            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getActiveSheet();

            foreach ($sheet->getRowIterator($start, $end) as $row) {
                $cells = $this->rowToArray($row);
                if ($this->isEmptyRow($cells)) {
                    continue;
                }
                yield $row->getRowIndex() => $cells;
            }

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $reader);
        }
    }

    /**
     * @return array<int, mixed>
     */
    private function rowToArray(Row $row): array
    {
        $cells = [];
        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false);

        foreach ($cellIterator as $cell) {
            $value = $cell->getValue();

            if (is_numeric($value) && ExcelDate::isDateTimeFormatCode($cell->getStyle()->getNumberFormat()->getFormatCode())) {
                $value = ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
            } elseif ($value instanceof \DateTimeInterface) {
                $value = $value->format('Y-m-d');
            } elseif (is_string($value)) {
                $value = trim($value);
            }

            $cells[] = $value;
        }

        return $cells;
    }

    /**
     * @param  array<int, mixed>  $cells
     */
    private function isEmptyRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== null && $cell !== '') {
                return false;
            }
        }

        return true;
    }
}
