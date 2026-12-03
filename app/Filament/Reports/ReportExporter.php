<?php

namespace App\Filament\Reports;

use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams report data as CSV or XLSX files.
 */
class ReportExporter
{
    /**
     * @param  array<string, mixed>  $report
     */
    public static function toCsv(array $report): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, array_map(
            static fn (array $column): string => $column['label'],
            $report['columns'],
        ));

        foreach ($report['rows'] as $row) {
            fputcsv($handle, array_map(
                static fn (array $column): string|int|float => self::cellValue($row[$column['key']] ?? ''),
                $report['columns'],
            ));
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public static function csvDownload(array $report): StreamedResponse
    {
        $csv = self::toCsv($report);

        return response()->streamDownload(
            static function () use ($csv): void {
                echo $csv;
            },
            self::filename($report, 'csv'),
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public static function xlsxDownload(array $report): StreamedResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'triorcm-report-');

        if ($path === false) {
            throw new \RuntimeException('Unable to create a temporary file for the report export.');
        }

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(array_map(
            static fn (array $column): string => $column['label'],
            $report['columns'],
        )));

        foreach ($report['rows'] as $row) {
            $writer->addRow(Row::fromValues(array_map(
                static fn (array $column): string|int|float => self::cellValue($row[$column['key']] ?? ''),
                $report['columns'],
            )));
        }

        $writer->close();

        return response()->streamDownload(
            static function () use ($path): void {
                readfile($path);
                @unlink($path);
            },
            self::filename($report, 'xlsx'),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    private static function cellValue(mixed $cell): string|int|float
    {
        if (is_array($cell)) {
            return (string) ($cell['label'] ?? '');
        }

        if (is_int($cell) || is_float($cell)) {
            return $cell;
        }

        return (string) ($cell ?? '');
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private static function filename(array $report, string $extension): string
    {
        return Str::slug($report['title']).'-'.now()->format('Ymd-His').'.'.$extension;
    }
}
