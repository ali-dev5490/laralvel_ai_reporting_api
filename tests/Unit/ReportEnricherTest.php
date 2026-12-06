<?php

declare(strict_types=1);

use AliDev\AiReports\Reports\ReportEnricher;

it('pivots yoy rows into sorted month series', function () {
    $enricher = new ReportEnricher;
    $payload = [
        'rows' => [
            ['year_label' => '2024', 'month_key' => '2024-03', 'revenue' => 300],
            ['year_label' => '2025', 'month_key' => '2025-03', 'revenue' => 400],
            ['year_label' => '2024', 'month_key' => '2024-01', 'revenue' => 100],
        ],
        'totals' => ['row_count' => 3],
        'columns' => [],
        'chart' => ['type' => 'multi_line', 'x' => 'month_key'],
    ];
    $spec = ['title' => 'YoY revenue', 'chart_type' => 'multi_line', 'rows_field' => 'yoyRows'];

    $out = $enricher->enrich($payload, $spec, []);

    expect($out['rows'][0]['month'])->toBe('Jan')
        ->and($out['chart']['series'])->toEqual(['2024', '2025'])
        ->and($out['rows'][2]['2025'])->toBe(400.0);
});

it('normalizes funnel steps to be monotonically decreasing', function () {
    $enricher = new ReportEnricher;
    $payload = [
        'rows' => [
            ['funnel_step' => 'cart', 'count' => 3000],
            ['funnel_step' => 'checkout', 'count' => 2100],
            ['funnel_step' => 'payment', 'count' => 1700],
            ['funnel_step' => 'completed', 'count' => 2821],
        ],
        'totals' => [],
        'columns' => [],
        'chart' => ['type' => 'funnel', 'funnel_steps' => ['cart', 'checkout', 'payment', 'completed']],
    ];

    $out = $enricher->enrich($payload, ['chart_type' => 'funnel', 'funnel_steps' => ['cart', 'checkout', 'payment', 'completed']], []);
    $counts = array_column($out['rows'], 'count');

    expect($counts)->toBe([3000, 2100, 1700, 1700]);
});

it('computes kpi totals from aggregate aliases', function () {
    $enricher = new ReportEnricher;
    $graphqlData = [
        'revenueTotal' => [['metrics' => json_encode(['value' => 125000])]],
        'orderCount' => [['metrics' => json_encode(['value' => 500])]],
        'trend' => [
            ['group' => json_encode(['placed_on' => '2025-01-01']), 'metrics' => json_encode(['value' => 1000])],
        ],
        'ordersTrend' => [
            ['group' => json_encode(['placed_on' => '2025-01-01']), 'metrics' => json_encode(['value' => 4])],
        ],
    ];
    $payload = [
        'rows' => [],
        'totals' => ['row_count' => 0],
        'columns' => [],
        'chart' => ['type' => 'kpi'],
    ];
    $spec = ['chart_type' => 'kpi'];

    $out = $enricher->enrich($payload, $spec, $graphqlData);

    expect($out['totals']['kpi']['revenue'])->toBe(125000.0)
        ->and($out['totals']['kpi']['orders'])->toBe(500.0)
        ->and($out['totals']['kpi']['aov'])->toBe(250.0)
        ->and($out['chart']['kpis'])->not->toBeEmpty();
});

it('fills review ratings for stars 1 through 5 without revenue columns', function () {
    $enricher = new ReportEnricher;
    $payload = [
        'rows' => [
            ['rating' => 3, 'value' => 40],
            ['rating' => 5, 'value' => 120],
        ],
        'totals' => [],
        'columns' => [],
        'chart' => ['type' => 'bar'],
    ];
    $spec = ['title' => 'Review ratings', 'chart_type' => 'bar'];

    $out = $enricher->enrich($payload, $spec, []);

    expect($out['rows'])->toHaveCount(5)
        ->and($out['rows'][0]['review_count'])->toBe(0)
        ->and($out['rows'][2]['review_count'])->toBe(40)
        ->and($out['totals']['kpi']['average_rating'])->toBeGreaterThan(3.5)
        ->and(collect($out['columns'])->pluck('label')->all())->toContain('Reviews');
});

it('enables dual axis for refunds multi-line charts', function () {
    $enricher = new ReportEnricher;
    $payload = [
        'rows' => [
            ['month_label' => 'Jan 2025', 'revenue' => 90000, 'refunds' => 12],
        ],
        'totals' => [],
        'columns' => [],
        'chart' => ['type' => 'multi_line', 'series' => ['revenue', 'refunds']],
    ];
    $spec = ['title' => 'Refunds trend', 'chart_type' => 'multi_line', 'series' => ['revenue', 'refunds']];

    $out = $enricher->enrich($payload, $spec, []);

    expect($out['chart']['dual_axis'])->toBeTrue();
});

it('flags critical inventory rows below reorder level', function () {
    $enricher = new ReportEnricher;
    $payload = [
        'rows' => [
            ['product_name' => 'A', 'quantity' => 4, 'reorder_level' => 30],
            ['product_name' => 'B', 'quantity' => 40, 'reorder_level' => 30],
        ],
        'totals' => [],
        'columns' => [],
        'chart' => ['type' => 'grouped_bar', 'inventory_critical' => true, 'series' => ['quantity', 'reorder_level']],
    ];
    $spec = ['title' => 'Inventory alerts', 'chart_type' => 'grouped_bar', 'inventory_critical' => true];

    $out = $enricher->enrich($payload, $spec, []);

    expect($out['rows'][0]['is_critical'])->toBeTrue()
        ->and($out['rows'][1]['is_critical'])->toBeFalse();
});
