<?php

declare(strict_types=1);

namespace AliDev\AiReports\Ai\Drivers;

use AliDev\AiReports\Contracts\AiDriverInterface;
use Illuminate\Support\Str;

class FakeAiDriver implements AiDriverInterface
{
    private int $attempt = 0;

    /** @param  list<string>  $relevantTables */
    public function planReport(string $question, string $schemaSdl, array $relevantTables): array
    {
        $this->attempt++;
        $table = $relevantTables[0] ?? 'ads';
        $camel = Str::camel($table);

        if ($this->attempt === 1 && str_contains(strtolower($question), 'retry-test')) {
            return [
                'graphql_query' => '{ nonExistentField { id } }',
                'variables' => [],
                'report_spec' => ['title' => 'Bad', 'chart_type' => 'table'],
            ];
        }

        return [
            'graphql_query' => "{\n  {$camel}(limit: 10, orderBy: \"{\\\"id\\\":\\\"desc\\\"}\") {\n    id\n  }\n}",
            'variables' => [],
            'report_spec' => [
                'title' => 'Report: '.$question,
                'chart_type' => 'bar',
                'dimensions' => ['id'],
                'metrics' => ['count'],
            ],
            'summary' => 'Fake AI generated a sample report for demonstration purposes.',
        ];
    }

    public function resetAttempts(): void
    {
        $this->attempt = 0;
    }
}
