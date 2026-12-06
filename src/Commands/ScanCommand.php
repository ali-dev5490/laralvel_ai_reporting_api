<?php

declare(strict_types=1);

namespace AliDev\AiReports\Commands;

use AliDev\AiReports\Schema\SchemaMapRepository;
use AliDev\AiReports\Schema\SchemaScanner;
use Illuminate\Console\Command;

class ScanCommand extends Command
{
    protected $signature = 'ai-reports:scan {--connection=}';

    protected $description = 'Introspect the database and cache the AI Reports schema map';

    public function handle(SchemaScanner $scanner, SchemaMapRepository $repository): int
    {
        $connection = $this->option('connection');
        $map = $scanner->scan($connection);
        $repository->store($map);

        $this->info('Scanned '.count($map->tables).' tables on connection ['.$map->connection.'].');

        return self::SUCCESS;
    }
}
