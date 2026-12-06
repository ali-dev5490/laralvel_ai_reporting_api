<?php

declare(strict_types=1);

namespace AliDev\AiReports\Http\Controllers;

use AliDev\AiReports\Models\AiReportDelivery;
use AliDev\AiReports\Models\AiReportSchedule;
use AliDev\AiReports\Services\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __construct(private readonly ScheduleService $scheduleService) {}

    public function index(): JsonResponse
    {
        return response()->json(AiReportSchedule::query()->orderByDesc('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ai_report_id' => ['required', 'integer'],
            'frequency' => ['required', 'in:daily,weekly,monthly'],
            'day_of_week' => ['nullable', 'integer', 'between:0,6'],
            'day_of_month' => ['nullable', 'integer', 'between:1,31'],
            'last_day_of_month' => ['boolean'],
            'time' => ['required', 'date_format:H:i'],
            'timezone' => ['nullable', 'string'],
            'recipients' => ['required', 'array', 'min:1'],
            'recipients.*' => ['email'],
            'format' => ['nullable', 'in:csv,xlsx,pdf'],
            'skip_if_empty' => ['boolean'],
            'only_if_changed' => ['boolean'],
        ]);

        $this->scheduleService->validateRecipients($data['recipients']);

        $schedule = AiReportSchedule::query()->create([
            ...$data,
            'user_id' => $request->user()?->id,
            'timezone' => $data['timezone'] ?? config('ai-reports.schedules.default_timezone'),
            'active' => true,
        ]);
        $schedule->update(['next_run_at' => $this->scheduleService->computeNextRunAt($schedule)]);

        return response()->json($schedule->fresh(), 201);
    }

    public function update(int $id, Request $request): JsonResponse
    {
        $schedule = AiReportSchedule::query()->findOrFail($id);
        $data = $request->validate([
            'active' => ['boolean'],
            'recipients' => ['sometimes', 'array', 'min:1'],
            'recipients.*' => ['email'],
            'time' => ['sometimes', 'date_format:H:i'],
            'skip_if_empty' => ['boolean'],
            'only_if_changed' => ['boolean'],
        ]);

        if (isset($data['recipients'])) {
            $this->scheduleService->validateRecipients($data['recipients']);
        }

        $schedule->update($data);
        if (isset($data['time']) || isset($data['active'])) {
            $schedule->update(['next_run_at' => $this->scheduleService->computeNextRunAt($schedule)]);
        }

        return response()->json($schedule->fresh());
    }

    public function destroy(int $id): JsonResponse
    {
        AiReportSchedule::query()->whereKey($id)->delete();

        return response()->json(['deleted' => true]);
    }

    public function deliveries(int $id): JsonResponse
    {
        return response()->json(
            AiReportDelivery::query()->where('schedule_id', $id)->orderByDesc('id')->get()
        );
    }
}
