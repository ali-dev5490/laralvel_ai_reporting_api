<?php

declare(strict_types=1);

namespace AliDev\AiReports\Schema;

final class RelationDefinition
{
    public const BELONGS_TO = 'belongs_to';

    public const HAS_MANY = 'has_many';

    public const MANY_TO_MANY = 'many_to_many';

    public function __construct(
        public readonly string $type,
        public readonly string $relatedTable,
        public readonly string $foreignKey,
        public readonly string $ownerKey,
        public readonly bool $inferred,
        public readonly ?string $pivotTable = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'related_table' => $this->relatedTable,
            'foreign_key' => $this->foreignKey,
            'owner_key' => $this->ownerKey,
            'inferred' => $this->inferred,
            'pivot_table' => $this->pivotTable,
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            type: (string) $data['type'],
            relatedTable: (string) $data['related_table'],
            foreignKey: (string) $data['foreign_key'],
            ownerKey: (string) ($data['owner_key'] ?? 'id'),
            inferred: (bool) ($data['inferred'] ?? false),
            pivotTable: $data['pivot_table'] ?? null,
        );
    }
}
