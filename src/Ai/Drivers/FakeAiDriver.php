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

        if ($this->attempt === 1 && str_contains(strtolower($question), 'retry-test')) {
            return [
                'graphql_query' => '{ nonExistentField { id } }',
                'variables' => [],
                'report_spec' => ['title' => 'Bad', 'chart_type' => 'table'],
            ];
        }

        $catalog = FakeAiReportCatalog::match($question);
        if ($catalog !== null) {
            return [
                'graphql_query' => $catalog['graphql_query'],
                'variables' => [],
                'report_spec' => $catalog['report_spec'],
                'summary' => $catalog['summary'],
            ];
        }

        $table = $relevantTables[0] ?? 'orders';
        $camel = Str::camel($table);

        return [
            'graphql_query' => "{\n  {$camel}(limit: 10) { id }\n}",
            'variables' => [],
            'report_spec' => [
                'title' => 'Report: '.$question,
                'chart_type' => 'table',
                'dimensions' => ['id'],
                'metrics' => ['count'],
            ],
            'summary' => 'Fake AI mapped this prompt to a default table listing.',
        ];
    }

    public function resetAttempts(): void
    {
        $this->attempt = 0;
    }
}
