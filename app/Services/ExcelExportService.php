<?php

namespace App\Services;

use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelExportService
{
    /**
     * Write rows into a temporary .xlsx file and return a Laravel download response.
     *
     * @param  iterable<int, array<string, mixed>>  $rows
     */
    public static function download(string $filename, iterable $rows): BinaryFileResponse
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_') . '.xlsx';
        $writer = SimpleExcelWriter::create($tmpFile);

        foreach ($rows as $row) {
            $writer->addRow($row);
        }

        $writer->close();

        return response()->download($tmpFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
