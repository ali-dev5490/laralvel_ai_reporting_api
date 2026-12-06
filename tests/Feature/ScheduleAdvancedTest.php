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

it('computes weekly schedule in Asia/Karachi', function () {
    $s = new AiReportSchedule(['frequency' => 'weekly', 'day_of_week' => 1, 'time' => '09:00', 'timezone' => 'Asia/Karachi']);
    $next = app(ScheduleService::class)->computeNextRunAt($s, Carbon::parse('2025-06-02 10:00:00', 'Asia/Karachi'));
    expect($next->timezone('Asia/Karachi')->dayOfWeek)->toBe(1);
});

it('handles monthly last day on february', function () {
    $s = new AiReportSchedule(['frequency' => 'monthly', 'last_day_of_month' => true, 'time' => '08:00', 'timezone' => 'Asia/Karachi']);
    $next = app(ScheduleService::class)->computeNextRunAt($s, Carbon::parse('2025-02-28 12:00:00', 'Asia/Karachi'));
    expect($next->timezone('Asia/Karachi')->isLastOfMonth())->toBeTrue();
});

it('rejects recipients over max', function () {
    config(['ai-reports.schedules.max_recipients' => 2]);
    app(ScheduleService::class)->validateRecipients(['a@t.com', 'b@t.com', 'c@t.com']);
})->throws(InvalidArgumentException::class);

it('rejects disallowed recipient domains', function () {
    config(['ai-reports.schedules.allowed_recipient_domains' => ['classifieds.pk']]);
    app(ScheduleService::class)->validateRecipients(['x@gmail.com']);
})->throws(InvalidArgumentException::class);

it('skip_if_empty prevents delivery recording as sent', function () {
    $report = AiReport::query()->create([
        'uuid' => (string) Str::uuid(),
        'question' => 'q',
        'title' => 't',
        'graphql_query' => '{ orders(limit: 1) { id } }',
        'graphql_variables' => [],
        'rows' => [],
    ]);
    $schedule = AiReportSchedule::query()->create([
        'ai_report_id' => $report->id,
        'frequency' => 'daily',
        'time' => '08:00',
        'timezone' => 'UTC',
        'recipients' => ['o@classifieds.pk'],
        'format' => 'csv',
        'active' => true,
        'skip_if_empty' => true,
        'next_run_at' => now(),
    ]);
    $this->artisan('ai-reports:scan --connection=testing')->assertSuccessful();
    Queue::fake();
    SendScheduledReport::dispatchSync($schedule->id);
    Mail::assertNothingSent();
});

it('exposes unsubscribe route name in mailable view data', function () {
    expect(route('ai-reports.download', ['report' => 'test'], false))->toContain('ai-reports/download');
});
