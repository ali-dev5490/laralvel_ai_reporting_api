<?php

declare(strict_types=1);

namespace AliDev\AiReports\Exports;

use AliDev\AiReports\Models\AiReport;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ReportExcelExport implements FromArray, WithHeadings
{
    public function __construct(private readonly AiReport $report) {}

    public function headings(): array
    {
        $columns = array_column((array) $this->report->columns, 'key');
        if ($columns === [] && is_array($this->report->rows[0] ?? null)) {
            return array_keys($this->report->rows[0]);
        }

        return $columns;
    }

    public function array(): array
    {
        $columns = $this->headings();
        $out = [];
        foreach ((array) $this->report->rows as $row) {
            $line = [];
            foreach ($columns as $col) {
                $line[] = data_get($row, $col);
            }
            $out[] = $line;
        }

        return $out;
    }
}
