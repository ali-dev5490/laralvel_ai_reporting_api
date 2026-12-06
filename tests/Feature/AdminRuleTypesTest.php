<?php

declare(strict_types=1);

use AliDev\AiReports\Models\AiReportRule;
use AliDev\AiReports\Models\AiReportRuleAudit;
use AliDev\AiReports\Rules\RuleEngine;
use AliDev\AiReports\Tests\Fixtures\User;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    Gate::define('ai-reports.manage-rules', fn () => true);
    $this->admin = User::query()->create([
        'name' => 'Admin',
        'email' => 'admin-'.uniqid().'@test.test',
        'password' => bcrypt('x'),
        'is_admin' => true,
        'country' => 'pk',
    ]);
});

it('block_table except_role allows named role', function () {
    AiReportRule::query()->create(['type' => 'block_table', 'target' => 'payments', 'except_role' => 'admin', 'active' => true]);
    app(RuleEngine::class)->refresh();
    app(RuleEngine::class)->assertTableAllowed('payments', (object) ['role' => 'admin']);
    app(RuleEngine::class)->assertTableAllowed('payments', (object) ['role' => 'viewer']);
})->throws(RuntimeException::class);

it('block_column prevents column access', function () {
    AiReportRule::query()->create(['type' => 'block_column', 'target' => 'orders.status', 'active' => true]);
    app(RuleEngine::class)->refresh();
    app(RuleEngine::class)->assertColumnAllowed('orders.status');
})->throws(RuntimeException::class);

it('mask_column masks configured values', function () {
    AiReportRule::query()->create(['type' => 'mask_column', 'target' => 'users.phone', 'payload' => '****', 'active' => true]);
    app(RuleEngine::class)->refresh();
    expect(app(RuleEngine::class)->maskValue('users', 'phone', '03001234567'))->toContain('*');
});

it('deny_api_access blocks user role', function () {
    AiReportRule::query()->create(['type' => 'deny_api_access', 'role' => 'viewer', 'target' => '*', 'active' => true]);
    app(RuleEngine::class)->refresh();
    app(RuleEngine::class)->assertApiAccess((object) ['role' => 'viewer']);
})->throws(RuntimeException::class);

it('max_rows picks strictest limit', function () {
    AiReportRule::query()->create(['type' => 'max_rows', 'role' => 'viewer', 'target' => '*', 'payload' => '25', 'active' => true]);
    app(RuleEngine::class)->refresh();
    $limit = app(RuleEngine::class)->applyMaxRows(500, (object) ['role' => 'viewer']);
    expect($limit)->toBe(25);
});

it('time_window blocks outside hours', function () {
    AiReportRule::query()->create([
        'type' => 'time_window',
        'target' => '*',
        'role' => 'viewer',
        'payload' => json_encode(['start' => '23:59', 'end' => '23:59', 'timezone' => 'UTC']),
        'active' => true,
    ]);
    app(RuleEngine::class)->refresh();
    app(RuleEngine::class)->assertTimeWindow((object) ['role' => 'viewer']);
})->throws(RuntimeException::class);

it('audits admin rule create via api', function () {
    $this->actingAs($this->admin)->postJson('/api/ai-reports/admin/rules', [
        'type' => 'block_column',
        'target' => 'orders.internal_notes',
    ])->assertCreated();
    expect(AiReportRuleAudit::query()->count())->toBeGreaterThan(0);
});

it('core protected policy wins over admin relax attempts', function () {
    $this->actingAs($this->admin)->postJson('/api/ai-reports/admin/rules', [
        'type' => 'unblock',
        'target' => 'sessions',
    ])->assertStatus(422);
});
