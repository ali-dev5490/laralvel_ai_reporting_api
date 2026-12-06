<?php

declare(strict_types=1);

namespace AliDev\AiReports\GraphQL;

use AliDev\AiReports\Schema\RelationDefinition;
use AliDev\AiReports\Schema\SchemaMap;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\Schema;
use Illuminate\Support\Str;

class SchemaBuilder
{
    private array $typeCache = [];

    private ?InputObjectType $dateFilterInput = null;

    private ?ObjectType $aggregateRowType = null;

    public function build(SchemaMap $map): Schema
    {
        $this->typeCache = [];
        $this->dateFilterInput = null;
        $this->aggregateRowType = null;
        $queryFields = [];

        foreach ($map->tables as $tableName => $table) {
            $typeName = $this->typeName($tableName);
            $listField = Str::camel($tableName);
            $aggField = Str::camel($tableName).'Aggregate';

            $queryFields[$listField] = [
                'type' => Type::listOf($this->tableObjectType($tableName, $map)),
                'args' => $this->listArgs($tableName, $map),
                'resolve' => app(GraphQlExecutor::class)->listResolver($tableName, $map),
            ];

            $queryFields[$aggField] = [
                'type' => Type::listOf($this->aggregateType()),
                'args' => $this->aggregateArgs($tableName, $map),
                'resolve' => app(GraphQlExecutor::class)->aggregateResolver($tableName, $map),
            ];
        }

        $queryType = new ObjectType([
            'name' => 'Query',
            'fields' => fn () => $queryFields,
        ]);

        return new Schema(['query' => $queryType]);
    }

    public function toSdl(SchemaMap $map): string
    {
        $lines = ['type Query {'];
        foreach ($map->tables as $tableName => $table) {
            $listField = Str::camel($tableName);
            $lines[] = "  {$listField}(where: JSON, orderBy: JSON, limit: Int, dateFilter: DateFilterInput): [{$this->typeName($tableName)}!]!";
            $lines[] = '  '.Str::camel($tableName).'Aggregate(metric: String!, column: String, groupBy: [String!], where: JSON): [AggregateRow!]!';
        }
        $lines[] = '}';
        $lines[] = '';
        foreach ($map->tables as $tableName => $table) {
            $lines[] = "type {$this->typeName($tableName)} {";
            foreach ($table->columns as $col => $def) {
                $lines[] = "  {$col}: String";
            }
            foreach ($table->relations as $relName => $rel) {
                if ($rel->type === RelationDefinition::BELONGS_TO) {
                    $lines[] = "  {$relName}: {$this->typeName($rel->relatedTable)}";
                } elseif ($rel->type === RelationDefinition::HAS_MANY) {
                    $lines[] = "  {$relName}: [{$this->typeName($rel->relatedTable)}!]!";
                }
            }
            $lines[] = '}';
            $lines[] = '';
        }
        $lines[] = 'type AggregateRow { group: JSON metrics: JSON }';
        $lines[] = 'input DateFilterInput { preset: String days: Int from: String to: String column: String! }';

        return implode("\n", $lines);
    }

    /** @return array<string, mixed> */
    private function listArgs(string $tableName, SchemaMap $map): array
    {
        return [
            'where' => Type::string(),
            'orderBy' => Type::string(),
            'limit' => Type::int(),
            'dateFilter' => $this->dateFilterInput(),
        ];
    }

    /** @return array<string, mixed> */
    private function aggregateArgs(string $tableName, SchemaMap $map): array
    {
        return [
            'metric' => Type::nonNull(Type::string()),
            'column' => Type::string(),
            'groupBy' => Type::listOf(Type::string()),
            'where' => Type::string(),
        ];
    }

    private function tableObjectType(string $tableName, SchemaMap $map): ObjectType
    {
        if (isset($this->typeCache[$tableName])) {
            return $this->typeCache[$tableName];
        }

        $table = $map->getTable($tableName);
        if ($table === null) {
            throw new \InvalidArgumentException("Unknown table: {$tableName}");
        }

        $typeName = $this->typeName($tableName);

        // Register before resolving relation fields to break belongs_to / has_many cycles.
        $type = new ObjectType([
            'name' => $typeName,
            'fields' => function () use ($map, $table): array {
                $fields = [];
                foreach ($table->columns as $col => $def) {
                    $fields[$col] = ['type' => Type::string()];
                }

                foreach ($table->relations as $relName => $rel) {
                    if ($rel->type === RelationDefinition::BELONGS_TO) {
                        $fields[$relName] = [
                            'type' => $this->tableObjectType($rel->relatedTable, $map),
                        ];
                    } elseif ($rel->type === RelationDefinition::HAS_MANY) {
                        $fields[$relName] = [
                            'type' => Type::listOf($this->tableObjectType($rel->relatedTable, $map)),
                        ];
                    }
                }

                return $fields;
            },
        ]);

        $this->typeCache[$tableName] = $type;

        return $type;
    }

    private function aggregateType(): ObjectType
    {
        if ($this->aggregateRowType !== null) {
            return $this->aggregateRowType;
        }

        return $this->aggregateRowType = new ObjectType([
            'name' => 'AggregateRow',
            'fields' => [
                'group' => Type::string(),
                'metrics' => Type::string(),
            ],
        ]);
    }

    private function dateFilterInput(): InputObjectType
    {
        if ($this->dateFilterInput !== null) {
            return $this->dateFilterInput;
        }

        return $this->dateFilterInput = new InputObjectType([
            'name' => 'DateFilterInput',
            'fields' => [
                'preset' => Type::string(),
                'days' => Type::int(),
                'from' => Type::string(),
                'to' => Type::string(),
                'column' => Type::nonNull(Type::string()),
            ],
        ]);
    }

    private function typeName(string $table): string
    {
        return Str::studly(Str::singular($table));
    }
}
