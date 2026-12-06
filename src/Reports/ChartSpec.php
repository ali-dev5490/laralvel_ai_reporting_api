<?php

declare(strict_types=1);

namespace AliDev\AiReports\Reports;

final class ChartSpec
{
    public const TYPES = [
        'table', 'line', 'multi_line', 'bar', 'stacked_bar', 'grouped_bar', 'horizontal_bar', 'area',
        'donut', 'pie', 'combo', 'kpi', 'heatmap', 'funnel',
    ];

    /**
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    public static function normalize(array $spec): array
    {
        $type = (string) ($spec['chart_type'] ?? $spec['type'] ?? 'table');
        if (! in_array($type, self::TYPES, true)) {
            $type = 'table';
        }

        return [
            'type' => $type,
            'series' => array_values((array) ($spec['series'] ?? [])),
            'x' => $spec['x'] ?? $spec['dimensions'][0] ?? null,
            'y' => $spec['y'] ?? $spec['metrics'][0] ?? null,
            'stacked' => (bool) ($spec['stacked'] ?? false),
            'secondary_axis' => $spec['secondary_axis'] ?? null,
            'dimensions' => array_values((array) ($spec['dimensions'] ?? [])),
            'metrics' => array_values((array) ($spec['metrics'] ?? [])),
            'kpis' => array_values((array) ($spec['kpis'] ?? [])),
            'funnel_steps' => array_values((array) ($spec['funnel_steps'] ?? [])),
            'heatmap' => $spec['heatmap'] ?? null,
            'horizontal' => (bool) ($spec['horizontal'] ?? false),
            'dual_axis' => (bool) ($spec['dual_axis'] ?? false),
            'inventory_critical' => (bool) ($spec['inventory_critical'] ?? false),
            'series_metrics' => array_values((array) ($spec['series_metrics'] ?? $spec['series'] ?? [])),
            'labels' => array_values((array) ($spec['labels'] ?? [])),
            'rating_scale' => (bool) ($spec['rating_scale'] ?? false),
        ];
    }
}
