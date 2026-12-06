<?php

declare(strict_types=1);

use AliDev\AiReports\Reports\ChartSpec;

it('normalizes chart types and axes', function () {
    $chart = ChartSpec::normalize([
        'chart_type' => 'combo',
        'x' => 'month',
        'y' => 'revenue',
        'stacked' => true,
        'secondary_axis' => 'orders',
        'series' => ['2024', '2025'],
    ]);

    expect($chart['type'])->toBe('combo');
    expect($chart['x'])->toBe('month');
    expect($chart['stacked'])->toBeTrue();
    expect($chart['secondary_axis'])->toBe('orders');
});

it('falls back to table for unknown chart types', function () {
    expect(ChartSpec::normalize(['chart_type' => 'unknown'])['type'])->toBe('table');
});

it('supports all portfolio chart types', function (string $type) {
    expect(ChartSpec::normalize(['chart_type' => $type])['type'])->toBe($type);
})->with(ChartSpec::TYPES);
