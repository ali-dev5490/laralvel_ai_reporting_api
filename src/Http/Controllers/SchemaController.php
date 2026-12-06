<?php

declare(strict_types=1);

namespace AliDev\AiReports\Http\Controllers;

use AliDev\AiReports\GraphQL\SchemaBuilder;
use AliDev\AiReports\Schema\SchemaMapRepository;
use Illuminate\Http\JsonResponse;

class SchemaController extends Controller
{
    public function __construct(
        private readonly SchemaMapRepository $repository,
        private readonly SchemaBuilder $schemaBuilder,
    ) {}

    public function __invoke(): JsonResponse
    {
        $map = $this->repository->getOrScan();

        return response()->json([
            'connection' => $map->connection,
            'scanned_at' => $map->scannedAt->format(\DateTimeInterface::ATOM),
            'tables' => $map->toArray()['tables'],
            'graphql_sdl' => $this->schemaBuilder->toSdl($map),
        ]);
    }
}
