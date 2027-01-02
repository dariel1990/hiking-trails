<?php

namespace App\Http\Controllers\Concerns;

use Symfony\Component\HttpFoundation\StreamedResponse;

trait StreamsCsv
{
    /**
     * @param  list<string>  $headings
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    protected function streamCsv(string $name, array $headings, iterable $rows): StreamedResponse
    {
        $filename = $name.'-'.now()->timezone(config('app.local_timezone'))->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($headings, $rows): void {
            $out = fopen('php://output', 'w');
            // Lets Excel read accented names and currency symbols correctly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headings, escape: '');

            foreach ($rows as $row) {
                fputcsv($out, array_map($this->csvCell(...), $row), escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Names and phone numbers are typed by users. A leading = + - or @ would run as
     * a formula when the file is opened in a spreadsheet, so it is quoted.
     */
    private function csvCell(string|int|float|null $value): string|int|float|null
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
