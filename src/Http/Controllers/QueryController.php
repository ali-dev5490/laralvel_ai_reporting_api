<?php

declare(strict_types=1);

namespace AliDev\AiReports\Http\Controllers;

use AliDev\AiReports\Rules\RuleEngine;
use AliDev\AiReports\Services\AiReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QueryController extends Controller
{
    public function __construct(private readonly AiReportService $service) {}

    public function __invoke(Request $request): JsonResponse
    {
        app(RuleEngine::class)->assertApiAccess($request->user());
        app(RuleEngine::class)->assertTimeWindow($request->user());

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:2000'],
            'connection' => ['nullable', 'string'],
            'format' => ['nullable', 'in:json,csv,xlsx,pdf'],
        ]);

        $result = $this->service->ask(
            $validated['question'],
            $validated['connection'] ?? null,
            $request->user(),
        );

        $payload = $result['payload'];
        $payload['id'] = $result['report']->uuid;

        if (! empty($validated['format']) && $validated['format'] !== 'json') {
            $path = $this->service->export($result['report'], $validated['format']);

            return response()->json([
                'id' => $result['report']->uuid,
                'export_path' => $path,
                'format' => $validated['format'],
            ]);
        }

        return response()->json($payload);
    }
}
