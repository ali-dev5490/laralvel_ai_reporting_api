<?php

declare(strict_types=1);

namespace AliDev\AiReports\Schema;

use Illuminate\Support\Facades\Cache;

class SchemaMapRepository
{
    public function store(SchemaMap $map): void
    {
        $key = $this->cacheKey($map->connection);
        $ttl = (int) config('ai-reports.schema.cache_ttl', 3600);
        Cache::put($key, $map->toArray(), $ttl);
    }

    public function get(?string $connection = null): ?SchemaMap
    {
        $connectionName = $connection ?? config('ai-reports.connection') ?? config('database.default');
        $data = Cache::get($this->cacheKey($connectionName));

        if (! is_array($data)) {
            return null;
        }

        return SchemaMap::fromArray($data);
    }

    public function getOrScan(?string $connection = null): SchemaMap
    {
        $existing = $this->get($connection);
        if ($existing !== null) {
            return $existing;
        }

        $map = app(SchemaScanner::class)->scan($connection);
        $this->store($map);

        return $map;
    }

    private function cacheKey(string $connection): string
    {
        return config('ai-reports.schema.cache_key', 'ai-reports:schema-map').':'.$connection;
    }
}
