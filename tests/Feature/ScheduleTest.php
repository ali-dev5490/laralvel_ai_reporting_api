<?php

declare(strict_types=1);

use AliDev\AiReports\Models\AiReport;
use AliDev\AiReports\Models\AiReportSchedule;
use AliDev\AiReports\Scheduling\Jobs\SendScheduledReport;
use AliDev\AiReports\Services\ScheduleService;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    DemoSeeder::run();
    Mail::fake();
});

it('computes next run for daily weekly and monthly timezones', function () {
    $service = app(ScheduleService::class);
    $schedule = new AiReportSchedule([
        'frequency' => 'daily',
        'time' => '09:00',
        'timezone' => 'Asia/Karachi',
    ]);
    $next = $service->computeNextRunAt($schedule, Carbon::parse('2025-06-01 10:00:00', 'Asia/Karachi'));
    expect($next->timezone('Asia/Karachi')->format('Y-m-d H:i'))->toBe('2025-06-02 09:00');
});

it('computes monthly last day in karachi timezone', function () {
    $service = app(ScheduleService::class);
    $schedule = new AiReportSchedule([
        'frequency' => 'monthly',
        'last_day_of_month' => true,
        'time' => '08:30',
        'timezone' => 'Asia/Karachi',
    ]);
    $next = $service->computeNextRunAt($schedule, Carbon::parse('2025-02-28 12:00:00', 'Asia/Karachi'));
    expect($next->timezone('Asia/Karachi')->isLastOfMonth())->toBeTrue();
});

it('dispatches due schedules command', function () {
    Queue::fake();
    $report = AiReport::query()->create([
        'uuid' => (string) Str::uuid(),
        'question' => 'q',
        'title' => 't',
        'graphql_query' => '{ orders(limit: 1) { id } }',
        'graphql_variables' => [],
        'rows' => [],
    ]);

    AiReportSchedule::query()->create([
        'ai_report_id' => $report->id,
        'frequency' => 'daily',
        'time' => '08:00',
        'timezone' => 'UTC',
        'recipients' => ['owner@test.test'],
        'format' => 'csv',
        'active' => true,
        'next_run_at' => now()->subMinute(),
    ]);

    $this->artisan('ai-reports:scan --connection=testing')->assertSuccessful();
    $this->artisan('ai-reports:send-scheduled')->assertSuccessful();
    Queue::assertPushed(SendScheduledReport::class);
});
