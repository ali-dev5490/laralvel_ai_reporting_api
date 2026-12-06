<?php

declare(strict_types=1);

namespace AliDev\AiReports\Exports;

use AliDev\AiReports\Models\AiReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ReportExporter
{
    public function export(AiReport $report, string $format): string
    {
        $format = strtolower($format);
        $filename = 'ai-reports/'.$report->uuid.'.'.$format;

        return match ($format) {
            'csv' => $this->exportCsv($report, $filename),
            'xlsx', 'excel' => $this->exportExcel($report, $filename),
            'pdf' => $this->exportPdf($report, $filename),
            default => throw new \InvalidArgumentException("Unsupported export format [{$format}]."),
        };
    }

    private function exportCsv(AiReport $report, string $filename): string
    {
        $rows = (array) $report->rows;
        $columns = array_column((array) $report->columns, 'key');
        if ($columns === [] && $rows !== []) {
            $columns = array_keys($rows[0]);
        }

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $columns);
        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $col) {
                $line[] = data_get($row, $col);
            }
            fputcsv($handle, $line);
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        Storage::disk('local')->put($filename, $csv);

        return Storage::disk('local')->path($filename);
    }

    private function exportExcel(AiReport $report, string $filename): string
    {
        $export = new ReportExcelExport($report);
        Excel::store($export, $filename, 'local');

        return Storage::disk('local')->path($filename);
    }

    private function exportPdf(AiReport $report, string $filename): string
    {
        $pdf = Pdf::loadView('ai-reports::report-pdf', [
            'report' => $report,
        ]);
        Storage::disk('local')->put($filename, $pdf->output());

        return Storage::disk('local')->path($filename);
    }
}
