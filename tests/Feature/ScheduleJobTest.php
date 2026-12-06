<?php

declare(strict_types=1);

use AliDev\AiReports\Models\AiReport;
use AliDev\AiReports\Models\AiReportSchedule;
use AliDev\AiReports\Scheduling\Jobs\SendScheduledReport;
use AliDev\AiReports\Scheduling\Mail\ScheduledReportMail;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

beforeEach(function () {
    DemoSeeder::run();
    Mail::fake();
    $this->artisan('ai-reports:scan --connection=testing')->assertSuccessful();
});

it('sends mail when schedule runs with data', function () {
    $report = AiReport::query()->create([
        'uuid' => (string) Str::uuid(),
        'question' => 'orders',
        'title' => 'Daily',
        'graphql_query' => '{ orders(limit: 5) { id total status } }',
        'graphql_variables' => [],
        'rows' => [],
    ]);
    $schedule = AiReportSchedule::query()->create([
        'ai_report_id' => $report->id,
        'frequency' => 'daily',
        'time' => '08:00',
        'timezone' => 'UTC',
        'recipients' => ['owner@classifieds.pk'],
        'format' => 'csv',
        'active' => true,
        'skip_if_empty' => false,
    ]);
    SendScheduledReport::dispatchSync($schedule->id);
    Mail::assertSent(ScheduledReportMail::class);
});
