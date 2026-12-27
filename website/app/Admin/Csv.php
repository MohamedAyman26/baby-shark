<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Response;

final class Csv
{
    /**
     * @param list<string> $header
     * @param iterable<list<mixed>> $rows
     */
    public static function download(string $filename, array $header, iterable $rows): Response
    {
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, "\xEF\xBB\xBF"); // Excel needs the mark to read Arabic.
        fputcsv($stream, $header, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($stream, array_map(self::safe(...), $row), ',', '"', '');
        }
        rewind($stream);
        $body = (string) stream_get_contents($stream);
        fclose($stream);

        return new Response($body, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /** Spreadsheets run cells that begin like a formula; a leading quote makes them plain text. */
    public static function safe(mixed $value): string
    {
        $text = (string) ($value ?? '');

        return preg_match('/^[\s\x00]*[=+\-@\t\r]/', $text) === 1 && !is_numeric($text) ? "'" . $text : $text;
    }
}
