<?php

declare(strict_types=1);

namespace AliDev\AiReports\GraphQL;

use AliDev\AiReports\Core\ProtectedDataPolicy;
use AliDev\AiReports\Rules\RuleEngine;
use AliDev\AiReports\Schema\SchemaMap;
use Carbon\Carbon;
use GraphQL\GraphQL;
use GraphQL\Validator\DocumentValidator;
use GraphQL\Validator\Rules\DisableIntrospection;
use GraphQL\Validator\Rules\QueryComplexity;
use GraphQL\Validator\Rules\QueryDepth;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GraphQlExecutor
{
    private int $depth = 0;

    public function __construct(
        private readonly ProtectedDataPolicy $protectedDataPolicy,
        private readonly RuleEngine $ruleEngine,
        private readonly QueryGuard $queryGuard,
        private readonly SchemaBuilder $schemaBuilder,
    ) {}

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function execute(SchemaMap $map, string $query, array $variables = [], mixed $user = null): array
    {
        $this->ruleEngine->assertTimeWindow($user);
        $this->queryGuard->assertQueryAllowed($query, $map, $user);

        $schema = $this->schemaBuilder->build($map);
        $maxDepth = (int) config('ai-reports.limits.graphql_max_depth', 5);
        $maxComplexity = (int) config('ai-reports.limits.graphql_max_complexity', 120);

        DocumentValidator::addRule(new QueryDepth($maxDepth));
        DocumentValidator::addRule(new QueryComplexity($maxComplexity));
        DocumentValidator::addRule(new DisableIntrospection(DisableIntrospection::ENABLED));

        $timeout = (int) config('ai-reports.limits.query_timeout_seconds', 30);
        $started = microtime(true);

        $result = GraphQL::executeQuery($schema, $query, null, null, $variables);

        if ((microtime(true) - $started) > $timeout) {
            throw new \RuntimeException('Query exceeded timeout.');
        }

        if ($result->errors) {
            $messages = array_map(fn ($e) => $e->getMessage(), $result->errors);

            return ['errors' => $messages, 'data' => null];
        }

        $data = $result->data;
        if (is_array($data)) {
            $data = $this->redactDataTree($data);
        }

        return ['data' => $data, 'errors' => null];
    }

    public function listResolver(string $tableName, SchemaMap $map): \Closure
    {
        return function ($root, array $args) use ($tableName, $map) {
            $this->depth++;
            try {
                $connection = $map->connection;
                $query = DB::connection($connection)->table($tableName);

                $this->ruleEngine->applyRowScope($query, $tableName, auth()->user());

                if (! empty($args['dateFilter'])) {
                    $this->applyDateFilter($query, (array) $args['dateFilter']);
                }

                if (! empty($args['where'])) {
                    $where = is_string($args['where']) ? json_decode($args['where'], true) : $args['where'];
                    if (is_array($where)) {
                        foreach ($where as $col => $value) {
                            $this->assertColumnReadable($tableName, (string) $col, $map);
                            $query->where($col, $value);
                        }
                    }
                }

                if (! empty($args['orderBy'])) {
                    $order = is_string($args['orderBy']) ? json_decode($args['orderBy'], true) : $args['orderBy'];
                    if (is_array($order)) {
                        foreach ($order as $col => $dir) {
                            $this->assertColumnReadable($tableName, (string) $col, $map);
                            $query->orderBy($col, $dir === 'desc' ? 'desc' : 'asc');
                        }
                    }
                }

                $limit = min(
                    (int) ($args['limit'] ?? config('ai-reports.limits.default_row_limit', 500)),
                    (int) config('ai-reports.limits.max_row_limit', 2000),
                );
                $limit = $this->ruleEngine->applyMaxRows($limit, auth()->user());
                $query->limit($limit);

                $rows = $query->get()->map(fn ($row) => (array) $row)->all();
                $rows = $this->batchLoadRelations($rows, $tableName, $map, $args);

                return $this->protectedDataPolicy->filterOutputRows($rows);
            } finally {
                $this->depth--;
            }
        };
    }

    public function aggregateResolver(string $tableName, SchemaMap $map): \Closure
    {
        return function ($root, array $args) use ($tableName, $map) {
            $metric = strtolower((string) ($args['metric'] ?? 'count'));
            $column = $args['column'] ?? '*';
            $connection = $map->connection;
            $query = DB::connection($connection)->table($tableName);

            $this->ruleEngine->applyRowScope($query, $tableName, auth()->user());

            if (! empty($args['where'])) {
                $where = is_string($args['where']) ? json_decode($args['where'], true) : $args['where'];
                if (is_array($where)) {
                    foreach ($where as $col => $value) {
                        $query->where($col, $value);
                    }
                }
            }

            $allowed = ['count', 'sum', 'avg', 'min', 'max'];
            if (! in_array($metric, $allowed, true)) {
                throw new \InvalidArgumentException('Invalid aggregate metric.');
            }

            $groupBy = $args['groupBy'] ?? [];
            if ($groupBy !== []) {
                foreach ($groupBy as $g) {
                    $query->groupBy($g);
                }
                $select = array_map(fn ($g) => "{$g} as group_{$g}", $groupBy);
                $select[] = DB::raw("{$metric}({$column}) as metric_value");
                $query->select($select);
                $results = $query->get()->map(function ($row) use ($groupBy) {
                    $arr = (array) $row;
                    $group = [];
                    foreach ($groupBy as $g) {
                        $group[$g] = $arr["group_{$g}"] ?? null;
                    }

                    return [
                        'group' => json_encode($group),
                        'metrics' => json_encode(['value' => $arr['metric_value'] ?? null]),
                    ];
                })->all();

                return $results;
            }

            $value = match ($metric) {
                'count' => $query->count(),
                default => $query->{$metric}($column),
            };

            return [
                ['group' => '{}', 'metrics' => json_encode(['value' => $value])],
            ];
        };
    }

    /** @param  array<int, array<string, mixed>>  $rows */
    private function batchLoadRelations(array $rows, string $tableName, SchemaMap $map, array $args): array
    {
        $table = $map->getTable($tableName);
        if ($table === null || $rows === []) {
            return $rows;
        }

        foreach ($table->relations as $relName => $rel) {
            if ($rel->type !== 'belongs_to') {
                continue;
            }

            $foreignKey = $rel->foreignKey;
            $ids = array_values(array_unique(array_filter(array_column($rows, $foreignKey))));
            if ($ids === []) {
                continue;
            }

            $related = DB::connection($map->connection)
                ->table($rel->relatedTable)
                ->whereIn($rel->ownerKey, $ids)
                ->get()
                ->keyBy($rel->ownerKey);

            foreach ($rows as $i => $row) {
                $fkVal = $row[$foreignKey] ?? null;
                $rows[$i][$relName] = $fkVal !== null && isset($related[$fkVal])
                    ? (array) $related[$fkVal]
                    : null;
            }
        }

        return $rows;
    }

    private function applyDateFilter(Builder $query, array $filter): void
    {
        $column = $filter['column'] ?? 'created_at';
        $preset = $filter['preset'] ?? null;
        $now = Carbon::now();

        if ($preset === 'last_n_days' && isset($filter['days'])) {
            $query->where($column, '>=', $now->copy()->subDays((int) $filter['days']));

            return;
        }

        if ($preset === 'this_month') {
            $query->whereBetween($column, [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()]);

            return;
        }

        if ($preset === 'last_month') {
            $last = $now->copy()->subMonth();
            $query->whereBetween($column, [$last->startOfMonth(), $last->endOfMonth()]);

            return;
        }

        if ($preset === 'between' && isset($filter['from'], $filter['to'])) {
            $query->whereBetween($column, [$filter['from'], $filter['to']]);
        }
    }

    private function assertColumnReadable(string $table, string $column, SchemaMap $map): void
    {
        $extra = config('ai-reports.protected_data.additional_blocked_columns', []);
        if ($this->protectedDataPolicy->isColumnBlocked($column, $extra)) {
            Log::warning('ai-reports: blocked column in resolver', compact('table', 'column'));
            throw new \RuntimeException("Column [{$column}] is protected.");
        }
        $this->ruleEngine->assertColumnAllowed("{$table}.{$column}", auth()->user());
    }

    /** @param  array<string, mixed>  $data */
    private function redactDataTree(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $out[$key] = isset($value[0]) && is_array($value[0])
                    ? $this->protectedDataPolicy->filterOutputRows($value)
                    : $this->redactDataTree($value);
            } else {
                $out[$key] = $this->protectedDataPolicy->filterOutputValue($value, (string) $key);
            }
        }

        return $out;
    }
}
