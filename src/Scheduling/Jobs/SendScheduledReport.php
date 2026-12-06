<?php

declare(strict_types=1);

namespace AliDev\AiReports\Scheduling\Jobs;

use AliDev\AiReports\Models\AiReportSchedule;
use AliDev\AiReports\Scheduling\Mail\ScheduledReportMail;
use AliDev\AiReports\Services\AiReportService;
use AliDev\AiReports\Services\ScheduleService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SendScheduledReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $scheduleId) {}

    public function handle(AiReportService $reportService, ScheduleService $scheduleService): void
    {
        $schedule = AiReportSchedule::query()->with('report')->findOrFail($this->scheduleId);
        $report = $schedule->report;
        if ($report === null) {
            $scheduleService->recordDelivery($schedule, 'failed', 'Missing report');

            return;
        }

        try {
            $user = (object) ['id' => $schedule->user_id, 'role' => 'scheduler'];
            $result = $reportService->rerun($report, $user);
            $payload = $result['payload'];
            $rows = $payload['rows'] ?? [];

            if ($schedule->skip_if_empty && $rows === []) {
                $scheduleService->recordDelivery($schedule, 'skipped', 'Empty report');

                return;
            }

            $checksum = md5(json_encode($rows) ?: '');
            $last = $schedule->deliveries()->latest()->first();
            if ($schedule->only_if_changed && $last && $last->checksum === $checksum) {
                $scheduleService->recordDelivery($schedule, 'skipped', 'Unchanged');

                return;
            }

            $path = $reportService->export($report->fresh(), $schedule->format);
            $ttl = (int) config('ai-reports.schedules.signed_url_ttl_minutes', 1440);
            $downloadUrl = URL::temporarySignedRoute('ai-reports.download', now()->addMinutes($ttl), ['report' => $report->uuid]);

            foreach ($schedule->recipients as $email) {
                Mail::to($email)->send(new ScheduledReportMail($report, $payload, $path, $downloadUrl));
            }

            $scheduleService->recordDelivery($schedule, 'sent', null, count($rows), $checksum);
            $schedule->update(['next_run_at' => $scheduleService->computeNextRunAt($schedule)]);
        } catch (\Throwable $e) {
            $scheduleService->recordDelivery($schedule, 'failed', $e->getMessage());
            if ($schedule->user_id) {
                Mail::raw('Scheduled AI report failed: '.$e->getMessage(), function ($m) use ($schedule) {
                    $m->to(config('mail.from.address'))->subject('AI Report schedule failure #'.$schedule->id);
                });
            }
            throw $e;
        }
    }
}
