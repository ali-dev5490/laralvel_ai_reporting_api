<?php

declare(strict_types=1);

namespace AliDev\AiReports\Schema;

final class SchemaMap
{
    /**
     * @param  array<string, TableDefinition>  $tables
     */
    public function __construct(
        public readonly string $connection,
        public readonly array $tables,
        public readonly \DateTimeImmutable $scannedAt,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'connection' => $this->connection,
            'scanned_at' => $this->scannedAt->format(\DateTimeInterface::ATOM),
            'tables' => array_map(fn (TableDefinition $t) => $t->toArray(), $this->tables),
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $tables = [];
        foreach ($data['tables'] ?? [] as $name => $table) {
            $tables[$name] = TableDefinition::fromArray($name, $table);
        }

        return new self(
            connection: (string) ($data['connection'] ?? 'default'),
            tables: $tables,
            scannedAt: new \DateTimeImmutable($data['scanned_at'] ?? 'now'),
        );
    }

    public function getTable(string $name): ?TableDefinition
    {
        return $this->tables[$name] ?? null;
    }
}
