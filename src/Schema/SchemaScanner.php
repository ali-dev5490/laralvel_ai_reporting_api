<?php

declare(strict_types=1);

namespace AliDev\AiReports\Schema;

use AliDev\AiReports\Core\ProtectedDataPolicy;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SchemaScanner
{
    public function __construct(
        private readonly ProtectedDataPolicy $protectedDataPolicy,
    ) {}

    public function scan(?string $connection = null): SchemaMap
    {
        $connectionName = $connection ?? config('ai-reports.connection') ?? config('database.default');
        $schema = Schema::connection($connectionName);

        $include = config('ai-reports.schema.include_tables', []);
        $exclude = config('ai-reports.schema.exclude_tables', []);
        $extraBlocked = config('ai-reports.protected_data.additional_blocked_tables', []);
        $tableDescriptions = config('ai-reports.schema.table_descriptions', []);
        $columnDescriptions = config('ai-reports.schema.column_descriptions', []);
        $relationOverrides = config('ai-reports.schema.relations', []);
        $extraBlockedCols = config('ai-reports.protected_data.additional_blocked_columns', []);

        $rawTables = collect($schema->getTables())
            ->pluck('name')
            ->filter(function (string $table) use ($include, $exclude, $extraBlocked): bool {
                if (str_starts_with(strtolower($table), 'ai_report_') || strtolower($table) === 'ai_reports') {
                    return false;
                }
                if ($this->protectedDataPolicy->isTableBlocked($table, $extraBlocked)) {
                    return false;
                }
                if ($include !== [] && ! in_array($table, $include, true)) {
                    return false;
                }
                if (in_array($table, $exclude, true)) {
                    return false;
                }

                return true;
            })
            ->values()
            ->all();

        $definitions = [];
        $foreignKeysByTable = [];

        foreach ($rawTables as $tableName) {
            $columns = [];
            foreach ($schema->getColumns($tableName) as $column) {
                $colName = $column['name'];
                if ($this->protectedDataPolicy->isColumnBlocked($colName, $extraBlockedCols)) {
                    continue;
                }
                $columns[$colName] = new ColumnDefinition(
                    name: $colName,
                    type: (string) ($column['type_name'] ?? $column['type'] ?? 'string'),
                    nullable: (bool) ($column['nullable'] ?? true),
                    description: $columnDescriptions[$tableName][$colName] ?? null,
                );
            }

            $relations = [];
            foreach ($schema->getForeignKeys($tableName) as $fk) {
                $related = $fk['foreign_table'] ?? $fk['table'] ?? null;
                if ($related === null || $this->protectedDataPolicy->isTableBlocked($related, $extraBlocked)) {
                    continue;
                }
                $localCol = $fk['columns'][0] ?? $fk['column'] ?? null;
                $foreignCol = $fk['foreign_columns'][0] ?? $fk['foreign_column'] ?? 'id';
                if ($localCol === null || ! isset($columns[$localCol])) {
                    continue;
                }
                $relName = Str::singular($related);
                $relations[$relName] = new RelationDefinition(
                    type: RelationDefinition::BELONGS_TO,
                    relatedTable: $related,
                    foreignKey: $localCol,
                    ownerKey: $foreignCol,
                    inferred: false,
                );
                $foreignKeysByTable[$tableName][] = [
                    'local' => $localCol,
                    'related' => $related,
                    'foreign' => $foreignCol,
                ];
            }

            $this->inferRelations($tableName, $columns, $rawTables, $relations, $extraBlocked, $relationOverrides);

            $definitions[$tableName] = new TableDefinition(
                name: $tableName,
                columns: $columns,
                relations: $relations,
                description: $tableDescriptions[$tableName] ?? null,
                isPivot: $this->isPivotTable($tableName, $columns),
            );
        }

        $this->attachHasManyRelations($definitions, $foreignKeysByTable, $extraBlocked);

        return new SchemaMap(
            connection: $connectionName,
            tables: $definitions,
            scannedAt: new \DateTimeImmutable,
        );
    }

    /**
     * @param  array<string, ColumnDefinition>  $columns
     * @param  list<string>  $allTables
     * @param  array<string, RelationDefinition>  $relations
     * @param  array<string, mixed>  $overrides
     */
    private function inferRelations(
        string $tableName,
        array $columns,
        array $allTables,
        array &$relations,
        array $extraBlocked,
        array $overrides,
    ): void {
        foreach ($columns as $colName => $column) {
            if (! Str::endsWith($colName, '_id') || $colName === 'id') {
                continue;
            }

            $guessed = Str::plural(Str::beforeLast($colName, '_id'));
            $target = $overrides[$tableName][$colName] ?? $guessed;

            if (! in_array($target, $allTables, true)) {
                continue;
            }
            if ($this->protectedDataPolicy->isTableBlocked($target, $extraBlocked)) {
                continue;
            }

            $relName = Str::singular($target);
            if (isset($relations[$relName])) {
                continue;
            }

            $relations[$relName] = new RelationDefinition(
                type: RelationDefinition::BELONGS_TO,
                relatedTable: $target,
                foreignKey: $colName,
                ownerKey: 'id',
                inferred: ! isset($overrides[$tableName][$colName]),
            );
        }
    }

    /**
     * @param  array<string, TableDefinition>  $definitions
     * @param  array<string, list<array{local: string, related: string, foreign: string}>>  $foreignKeysByTable
     */
    private function attachHasManyRelations(array &$definitions, array $foreignKeysByTable, array $extraBlocked): void
    {
        foreach ($foreignKeysByTable as $childTable => $fks) {
            foreach ($fks as $fk) {
                $parent = $fk['related'];
                if (! isset($definitions[$parent])) {
                    continue;
                }
                $relName = Str::plural($childTable);
                if (isset($definitions[$parent]->relations[$relName])) {
                    continue;
                }

                $parentTable = $definitions[$parent];
                $newRelations = $parentTable->relations;
                $newRelations[$relName] = new RelationDefinition(
                    type: RelationDefinition::HAS_MANY,
                    relatedTable: $childTable,
                    foreignKey: $fk['local'],
                    ownerKey: $fk['foreign'],
                    inferred: false,
                );

                $definitions[$parent] = new TableDefinition(
                    name: $parentTable->name,
                    columns: $parentTable->columns,
                    relations: $newRelations,
                    description: $parentTable->description,
                    isPivot: $parentTable->isPivot,
                );
            }
        }

        foreach ($definitions as $table) {
            if (! $table->isPivot) {
                continue;
            }
            $cols = array_keys($table->columns);
            $idCols = array_values(array_filter($cols, fn (string $c) => Str::endsWith($c, '_id')));
            if (count($idCols) === 2) {
                [$a, $b] = $idCols;
                $tA = Str::plural(Str::beforeLast($a, '_id'));
                $tB = Str::plural(Str::beforeLast($b, '_id'));
                // pivot many-to-many handled at GraphQL layer via naming
            }
        }
    }

    /** @param  array<string, ColumnDefinition>  $columns */
    private function isPivotTable(string $name, array $columns): bool
    {
        $colNames = array_keys($columns);
        $idCols = array_filter($colNames, fn (string $c) => Str::endsWith($c, '_id'));

        return count($idCols) >= 2 && count($colNames) <= 5;
    }
}
