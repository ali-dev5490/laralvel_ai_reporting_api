<?php

declare(strict_types=1);

namespace AliDev\AiReports\GraphQL;

use AliDev\AiReports\Core\ProtectedDataPolicy;
use AliDev\AiReports\Rules\RuleEngine;
use AliDev\AiReports\Schema\SchemaMap;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class QueryGuard
{
    public function __construct(
        private readonly ProtectedDataPolicy $protectedDataPolicy,
        private readonly RuleEngine $ruleEngine,
    ) {}

    public function assertQueryAllowed(string $query, SchemaMap $map, mixed $user = null): void
    {
        $tables = $this->extractFieldNames($query);
        $extraBlocked = config('ai-reports.protected_data.additional_blocked_tables', []);
        $extraBlockedCols = config('ai-reports.protected_data.additional_blocked_columns', []);

        foreach ($tables as $table) {
            $snake = Str::snake($table);
            if ($this->protectedDataPolicy->isTableBlocked($snake, $extraBlocked)) {
                Log::warning('ai-reports: blocked GraphQL access to protected table', ['table' => $snake]);
                throw new \RuntimeException("Access to protected table [{$snake}] is forbidden.");
            }

            if (! $map->getTable($snake) && ! $map->getTable($table)) {
                continue;
            }

            $this->ruleEngine->assertTableAllowed($snake, $user);
        }

        foreach ($this->extractColumnReferences($query) as $ref) {
            if ($this->protectedDataPolicy->isColumnBlocked($ref, $extraBlockedCols)) {
                Log::warning('ai-reports: blocked GraphQL access to protected column', ['column' => $ref]);
                throw new \RuntimeException("Access to protected column [{$ref}] is forbidden.");
            }
            $this->ruleEngine->assertColumnAllowed($ref, $user);
        }
    }

    /** @return list<string> */
    private function extractFieldNames(string $query): array
    {
        preg_match_all('/\b([a-zA-Z_][a-zA-Z0-9_]*)\s*(?:\(|{)/', $query, $matches);

        return array_unique($matches[1] ?? []);
    }

    /** @return list<string> */
    private function extractColumnReferences(string $query): array
    {
        preg_match_all('/\b([a-zA-Z_][a-zA-Z0-9_]*)\s*:/', $query, $matches);
        $cols = $matches[1] ?? [];
        preg_match_all('/\b(where|orderBy|groupBy)\b/i', $query, $reserved);

        return array_values(array_diff(array_unique($cols), $reserved[1] ?? []));
    }
}
