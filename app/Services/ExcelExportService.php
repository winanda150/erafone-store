<?php

namespace App\Services;

use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelExportService
{
    /**
     * Write rows into a temporary .xlsx file and return a Laravel download response,
     * neutralizing spreadsheet formula injection payloads.
     *
     * @param  iterable<int, array<string, mixed>>  $rows
     */
    public static function download(string $filename, iterable $rows): BinaryFileResponse
    {
        $safeFilename = self::sanitizeFilename($filename, 'export.xlsx');
        $baseTmp = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($baseTmp === false) {
            throw new \RuntimeException('Gagal membuat berkas sementara untuk ekspor Excel.');
        }

        $tmpFile = $baseTmp . '.xlsx';
        @unlink($baseTmp);

        $writer = SimpleExcelWriter::create($tmpFile);

        foreach ($rows as $row) {
            $sanitizedRow = [];
            foreach ($row as $column => $value) {
                $sanitizedRow[(string) $column] = self::sanitizeCell($value);
            }
            $writer->addRow($sanitizedRow);
        }

        $writer->close();

        return response()->download($tmpFile, $safeFilename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Prevent Formula / CSV / DDE Injection in Excel, LibreOffice Calc, and Google Sheets.
     */
    public static function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || $value === '-') {
            return $value;
        }

        // Preserve benign formatted currency/metric summaries such as "+Rp 1,28 M (94 trx)" or "-Rp 840 jt (5 PO)"
        if (preg_match('/^[+-]Rp\s[0-9.,]+(?:\s?(?:jt|M|rb))?(?:\s*\([A-Za-z0-9\s.,%-]+\))?$/u', $value) === 1) {
            return $value;
        }

        if (preg_match('/^[\s]*[=+\-@|\t\r]/', $value) === 1) {
            return "'" . ltrim($value, "\t\r");
        }

        return $value;
    }

    public static function sanitizeFilename(string $filename, string $fallback): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._-]/', '-', basename($filename)) ?? '';
        $clean = trim($clean, '.-');

        return $clean !== '' ? $clean : $fallback;
    }
}
