<?php

declare(strict_types=1);

namespace AliDev\AiReports\Schema;

final class TableDefinition
{
    /**
     * @param  array<string, ColumnDefinition>  $columns
     * @param  array<string, RelationDefinition>  $relations
     */
    public function __construct(
        public readonly string $name,
        public readonly array $columns,
        public readonly array $relations,
        public readonly ?string $description = null,
        public readonly bool $isPivot = false,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'is_pivot' => $this->isPivot,
            'columns' => array_map(fn (ColumnDefinition $c) => $c->toArray(), $this->columns),
            'relations' => array_map(fn (RelationDefinition $r) => $r->toArray(), $this->relations),
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(string $name, array $data): self
    {
        $columns = [];
        foreach ($data['columns'] ?? [] as $colName => $col) {
            $columns[$colName] = is_array($col)
                ? ColumnDefinition::fromArray($colName, $col)
                : new ColumnDefinition($colName, (string) $col, true);
        }

        $relations = [];
        foreach ($data['relations'] ?? [] as $relName => $rel) {
            $relations[$relName] = RelationDefinition::fromArray(is_array($rel) ? $rel : []);
        }

        return new self(
            name: $name,
            columns: $columns,
            relations: $relations,
            description: $data['description'] ?? null,
            isPivot: (bool) ($data['is_pivot'] ?? false),
        );
    }
}
