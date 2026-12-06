<?php

declare(strict_types=1);

namespace AliDev\AiReports\Http\Controllers;

use AliDev\AiReports\GraphQL\GraphQlExecutor;
use AliDev\AiReports\Schema\SchemaMapRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GraphQlController extends Controller
{
    public function __construct(
        private readonly SchemaMapRepository $repository,
        private readonly GraphQlExecutor $executor,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string'],
            'variables' => ['nullable', 'array'],
        ]);

        $map = $this->repository->getOrScan();
        $result = $this->executor->execute(
            $map,
            $validated['query'],
            $validated['variables'] ?? [],
            $request->user(),
        );

        return response()->json($result);
    }
}
