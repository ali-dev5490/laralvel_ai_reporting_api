<?php

declare(strict_types=1);

use AliDev\AiReports\Models\AiReportRule;
use AliDev\AiReports\Models\AiReportRuleAudit;
use AliDev\AiReports\Rules\RuleEngine;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    Gate::define('ai-reports.manage-rules', fn () => true);
    $this->admin = $this->createAdminUser();
});

it('rejects allow rules via api', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/ai-reports/admin/rules', [
        'type' => 'allow',
        'target' => 'users.password',
    ]);

    $response->assertStatus(422);
});

it('creates deny rules and audits changes', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/ai-reports/admin/rules', [
        'type' => 'block_table',
        'target' => 'payments',
    ]);

    $response->assertCreated();
    expect(AiReportRule::count())->toBe(1);
    expect(AiReportRuleAudit::count())->toBe(1);
});

it('enforces block table rule at runtime', function () {
    AiReportRule::query()->create(['type' => 'block_table', 'target' => 'payments', 'active' => true]);
    app(RuleEngine::class)->refresh();
    app(RuleEngine::class)->assertTableAllowed('payments');
})->throws(RuntimeException::class);

it('rejects allow rule creation at engine level', function () {
    app(RuleEngine::class)->validateRulePayload('allow', 'users', null);
})->throws(InvalidArgumentException::class);
