<?php

declare(strict_types=1);

use AliDev\AiReports\GraphQL\GraphQlExecutor;
use AliDev\AiReports\Models\AiReportRule;
use AliDev\AiReports\Rules\RuleEngine;
use AliDev\AiReports\Schema\SchemaScanner;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;

beforeEach(function () {
    DemoSeeder::run();
    AiReportRule::query()->create([
        'type' => 'row_scope',
        'target' => 'orders.scope',
        'payload' => json_encode(['status' => 'archived']),
        'active' => true,
    ]);
    app(RuleEngine::class)->refresh();
    $this->map = app(SchemaScanner::class)->scan('testing');
});

it('applies row scope so only matching rows return', function () {
    $result = app(GraphQlExecutor::class)->execute($this->map, '{ orders(limit: 10) { id } }');
    expect($result['data']['orders'])->toBe([]);
});
