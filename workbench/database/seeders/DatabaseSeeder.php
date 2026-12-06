<?php

declare(strict_types=1);

namespace Workbench\Database\Seeders;

use AliDev\AiReports\Models\AiReport;
use AliDev\AiReports\Models\AiReportLog;
use AliDev\AiReports\Models\AiReportRule;
use AliDev\AiReports\Models\AiReportSchedule;
use AliDev\AiReports\Services\ScheduleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        (new EcommerceSeeder)->run(true);

        AiReportRule::query()->create(['type' => 'block_table', 'target' => 'payments', 'active' => true]);
        AiReportRule::query()->create(['type' => 'mask_column', 'target' => 'customers.phone', 'role' => 'viewer', 'payload' => '****', 'active' => true]);

        AiReportLog::query()->create([
            'action' => 'query.blocked',
            'context' => ['reason' => 'protected_table', 'table' => 'sessions', 'source' => 'graphql'],
        ]);

        $report = AiReport::query()->create([
            'uuid' => (string) Str::uuid(),
            'question' => 'Weekly sales overview for leadership',
            'title' => 'Weekly sales digest',
            'graphql_query' => '{ orders(limit: 10) { id total status placed_at } }',
            'graphql_variables' => [],
            'rows' => [],
        ]);

        $schedule = AiReportSchedule::query()->create([
            'ai_report_id' => $report->id,
            'frequency' => 'weekly',
            'day_of_week' => 1,
            'time' => '09:00',
            'timezone' => 'Asia/Karachi',
            'recipients' => ['ceo@shop.test'],
            'format' => 'csv',
            'active' => true,
            'skip_if_empty' => true,
            'only_if_changed' => true,
        ]);
        $schedule->update(['next_run_at' => app(ScheduleService::class)->computeNextRunAt($schedule)]);
    }
}
