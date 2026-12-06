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
        private readonly QueryFieldExtractor $fieldExtractor,
    ) {}

    public function assertQueryAllowed(string $query, SchemaMap $map, mixed $user = null): void
    {
        if ($this->fieldExtractor->isIntrospectionQuery($query)) {
            Log::warning('ai-reports: blocked GraphQL introspection query');
            throw new \RuntimeException('GraphQL introspection is disabled.');
        }

        $tables = $this->fieldExtractor->fieldNames($query);
        $extraBlocked = config('ai-reports.protected_data.additional_blocked_tables', []);
        $extraBlockedCols = config('ai-reports.protected_data.additional_blocked_columns', []);

        foreach ($tables as $table) {
            if (in_array($table, ['Query', 'query', '__schema', '__type'], true)) {
                continue;
            }

            $snake = Str::snake($table);
            if ($this->protectedDataPolicy->isTableBlocked($snake, $extraBlocked)
                || $this->protectedDataPolicy->isTableBlocked($table, $extraBlocked)) {
                Log::warning('ai-reports: blocked GraphQL access to protected table', ['table' => $snake]);
                throw new \RuntimeException("Access to protected table [{$snake}] is forbidden.");
            }

            if ($map->getTable($snake) || $map->getTable($table)) {
                $this->ruleEngine->assertTableAllowed($snake, $user);
            }

            if ($this->protectedDataPolicy->isColumnBlocked($snake, $extraBlockedCols)
                || $this->protectedDataPolicy->isColumnBlocked($table, $extraBlockedCols)) {
                Log::warning('ai-reports: blocked GraphQL selection of protected column', ['column' => $table]);
                throw new \RuntimeException("Access to protected column [{$table}] is forbidden.");
            }
        }
    }
}
