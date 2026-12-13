<?php

namespace App\Support;

class Csv
{
    public static function download(string $name, array $header, iterable $rows)
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads Bangla correctly
            fputcsv($out, $header, ',', '"', '');
            foreach ($rows as $row) {
                // Customer-typed text must not run as a spreadsheet formula.
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^\s*[=+\-@]/', $v) ? "'".$v : $v, $row), ',', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
