<?php

namespace App\Reporting\Service;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export tableur (CSV UTF-8 avec BOM et séparateur « ; »), qui s'ouvre
 * directement dans Excel ou LibreOffice.
 */
final class CsvExporter
{
    /**
     * @param list<string>             $headers
     * @param iterable<list<scalar|null>> $rows
     */
    public static function response(string $fileName, array $headers, iterable $rows): StreamedResponse
    {
        $response = new StreamedResponse(static function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(static fn ($v) => \is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $row), ';', '"', '');
            }
            fclose($out);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', \sprintf('attachment; filename="%s"', $fileName));

        return $response;
    }
}
