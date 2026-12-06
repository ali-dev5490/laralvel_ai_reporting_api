<?php

declare(strict_types=1);

use AliDev\AiReports\Exports\ReportExporter;
use AliDev\AiReports\Models\AiReport;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

it('exports csv excel and pdf', function () {
    Storage::fake('local');
    $report = AiReport::query()->create([
        'uuid' => (string) Str::uuid(),
        'question' => 'q',
        'title' => 'Sales',
        'columns' => [['key' => 'id', 'label' => 'ID', 'type' => 'string', 'role' => 'dimension']],
        'rows' => [['id' => 1]],
    ]);

    $exporter = app(ReportExporter::class);
    expect(file_exists($exporter->export($report, 'csv')))->toBeTrue();
    expect(file_exists($exporter->export($report, 'xlsx')))->toBeTrue();
    expect(file_exists($exporter->export($report, 'pdf')))->toBeTrue();
});
