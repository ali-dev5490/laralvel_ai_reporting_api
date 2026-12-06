<?php

declare(strict_types=1);

namespace AliDev\AiReports\Http\Controllers;

use AliDev\AiReports\Models\AiReport;
use AliDev\AiReports\Services\AiReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private readonly AiReportService $service) {}

    public function show(string $id): JsonResponse
    {
        $report = AiReport::query()->where('uuid', $id)->firstOrFail();

        return response()->json([
            'id' => $report->uuid,
            'question' => $report->question,
            'title' => $report->title,
            'summary' => $report->summary,
            'columns' => $report->columns,
            'rows' => $report->rows,
            'totals' => $report->totals,
            'chart' => ['type' => $report->chart_type],
            'meta' => $report->meta,
        ]);
    }

    public function rerun(string $id, Request $request): JsonResponse
    {
        $report = AiReport::query()->where('uuid', $id)->firstOrFail();
        $result = $this->service->rerun($report, $request->user());
        $payload = $result['payload'];
        $payload['id'] = $result['report']->uuid;

        return response()->json($payload);
    }
}
