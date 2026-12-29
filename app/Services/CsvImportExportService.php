<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvImportExportService
{
    /**
     * Neutralises Excel formula injection (=, +, -, @) before exporting CSV cells.
     */
    public function sanitizeCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    public function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, array_map([$this, 'sanitizeCell'], $headers));
            foreach ($rows as $row) {
                fputcsv($handle, array_map([$this, 'sanitizeCell'], $row));
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
