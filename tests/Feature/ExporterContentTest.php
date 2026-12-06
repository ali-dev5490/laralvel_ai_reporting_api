<?php

declare(strict_types=1);

use AliDev\AiReports\Exports\ReportExporter;
use AliDev\AiReports\Models\AiReport;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

it('csv export contains headers and row values', function () {
    Storage::fake('local');
    $report = AiReport::query()->create([
        'uuid' => (string) Str::uuid(),
        'question' => 'q',
        'title' => 'T',
        'columns' => [
            ['key' => 'id', 'label' => 'ID', 'type' => 'string', 'role' => 'dimension'],
            ['key' => 'title', 'label' => 'Title', 'type' => 'string', 'role' => 'dimension'],
        ],
        'rows' => [['id' => 7, 'title' => 'Bike']],
    ]);
    $path = app(ReportExporter::class)->export($report, 'csv');
    $content = file_get_contents($path);
    expect($content)->toContain('id')->toContain('Bike');
});
