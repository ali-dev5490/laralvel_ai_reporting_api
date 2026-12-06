<?php

declare(strict_types=1);

namespace AliDev\AiReports\Commands;

use AliDev\AiReports\Models\AiReportSchedule;
use AliDev\AiReports\Scheduling\Jobs\SendScheduledReport;
use Illuminate\Console\Command;

class SendScheduledCommand extends Command
{
    protected $signature = 'ai-reports:send-scheduled';

    protected $description = 'Dispatch due scheduled AI reports';

    public function handle(): int
    {
        $due = AiReportSchedule::query()
            ->where('active', true)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', now())
            ->get();

        foreach ($due as $schedule) {
            SendScheduledReport::dispatch($schedule->id);
            $this->info("Dispatched schedule #{$schedule->id}");
        }

        return self::SUCCESS;
    }
}
