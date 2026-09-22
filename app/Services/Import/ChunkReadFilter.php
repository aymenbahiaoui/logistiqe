<?php

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/**
 * Restricts an XLSX reader to a bounded row range so PhpSpreadsheet only
 * populates cell values for that range when `load()` runs. Used by
 * SpreadsheetReader to read very large workbooks chunk by chunk instead of
 * materializing the whole sheet in memory at once (PhpSpreadsheet has no
 * true streaming reader, so re-loading with a narrow filter per chunk, then
 * disconnecting the worksheet, is the documented mitigation).
 */
class ChunkReadFilter implements IReadFilter
{
    public function __construct(
        private readonly int $startRow,
        private readonly int $endRow
    ) {}

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return $row >= $this->startRow && $row <= $this->endRow;
    }
}
