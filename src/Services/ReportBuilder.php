<?php

declare(strict_types=1);

namespace AliDev\AiReports\Services;

use AliDev\AiReports\Core\ProtectedDataPolicy;
use AliDev\AiReports\Reports\ChartSpec;
use AliDev\AiReports\Reports\ReportEnricher;
use AliDev\AiReports\Rules\RuleEngine;
use Illuminate\Support\Str;

class ReportBuilder
{
    public function __construct(
        private readonly ProtectedDataPolicy $protectedDataPolicy,
        private readonly RuleEngine $ruleEngine,
        private readonly ReportEnricher $reportEnricher,
    ) {}

    /**
     * @param  array<string, mixed>  $plan
     * @param  array<string, mixed>|null  $graphqlResult
     * @return array<string, mixed>
     */
    public function build(string $question, array $plan, ?array $graphqlResult, float $durationMs): array
    {
        $spec = (array) ($plan['report_spec'] ?? []);
        $data = is_array($graphqlResult['data'] ?? null) ? $graphqlResult['data'] : [];
        $rows = $this->reportEnricher->extractPrimaryRows($data, $spec);
        if ($rows === []) {
            $rows = $this->flattenGraphqlData($data);
        }
        $rows = $this->normalizeAggregateRows($rows);
        $rows = $this->protectedDataPolicy->filterOutputRows($rows);

        foreach ($rows as $i => $row) {
            foreach ($row as $col => $val) {
                $rows[$i][$col] = $this->ruleEngine->maskValue('report', (string) $col, $val);
            }
        }

        $columns = $this->inferColumns($rows, $spec);
        $chart = ChartSpec::normalize($spec);
        $totals = ['row_count' => count($rows)];
        foreach ($chart['metrics'] as $metric) {
            if (is_string($metric) && $metric !== '' && $rows !== []) {
                $totals[$metric] = array_sum(array_map(fn ($r) => (float) ($r[$metric] ?? 0), $rows));
            }
        }

        $payload = [
            'question' => $question,
            'title' => (string) ($spec['title'] ?? 'AI Report'),
            'summary' => $plan['summary'] ?? null,
            'columns' => $columns,
            'rows' => $rows,
            'totals' => $totals,
            'chart' => $chart,
            'meta' => [
                'graphql' => [
                    'query' => $plan['graphql_query'] ?? null,
                    'variables' => $plan['variables'] ?? [],
                ],
                'duration_ms' => round($durationMs, 2),
                'row_count' => count($rows),
            ],
        ];

        return $this->reportEnricher->enrich($payload, $spec, $data);
    }

    /** @param  array<string, mixed>  $data @return list<array<string, mixed>> */
    private function flattenGraphqlData(array $data): array
    {
        if ($data === []) {
            return [];
        }

        foreach ($data as $value) {
            if (is_array($value) && isset($value[0]) && is_array($value[0])) {
                return $value;
            }
            if (is_array($value) && ! isset($value[0])) {
                return [$value];
            }
        }

        return [];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function normalizeAggregateRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (isset($row['group'], $row['metrics'])) {
                $group = json_decode((string) $row['group'], true);
                $metrics = json_decode((string) $row['metrics'], true);
                $flat = array_merge(is_array($group) ? $group : [], is_array($metrics) ? $metrics : []);
                if (isset($flat['value']) && ! isset($flat['revenue'])) {
                    $flat['revenue'] = $flat['value'];
                }
                $out[] = $flat;

                continue;
            }
            $out[] = $row;
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $spec
     * @return list<array{key: string, label: string, type: string, role: string}>
     */
    private function inferColumns(array $rows, array $spec): array
    {
        $keys = $rows === [] ? [] : array_keys($rows[0]);
        $dimensions = array_map('strval', $spec['dimensions'] ?? []);
        $metrics = array_map('strval', $spec['metrics'] ?? []);

        $columns = [];
        foreach ($keys as $key) {
            $role = in_array($key, $metrics, true) ? 'metric' : (in_array($key, $dimensions, true) ? 'dimension' : 'dimension');
            $columns[] = [
                'key' => $key,
                'label' => Str::headline($key),
                'type' => 'string',
                'role' => $role,
            ];
        }

        return $columns;
    }
}
