<?php

declare(strict_types=1);

namespace AliDev\AiReports\Schema;

final class ColumnDefinition
{
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly bool $nullable,
        public readonly ?string $description = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type,
            'nullable' => $this->nullable,
            'description' => $this->description,
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(string $name, array $data): self
    {
        return new self(
            name: $name,
            type: (string) ($data['type'] ?? 'string'),
            nullable: (bool) ($data['nullable'] ?? true),
            description: $data['description'] ?? null,
        );
    }
}
