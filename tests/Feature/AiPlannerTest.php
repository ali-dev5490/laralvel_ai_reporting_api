<?php

declare(strict_types=1);

use AliDev\AiReports\Ai\AiPlanner;
use AliDev\AiReports\Schema\SchemaScanner;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;

beforeEach(function () {
    DemoSeeder::run();
    $this->map = app(SchemaScanner::class)->scan('testing');
});

it('plans a report with fake ai driver', function () {
    $planned = app(AiPlanner::class)->planAndValidate('Show latest orders', $this->map);
    expect($planned['attempts'])->toBeGreaterThanOrEqual(1);
    expect($planned['result']['data'])->not->toBeNull();
});

it('retries invalid graphql up to configured limit', function () {
    config(['ai-reports.ai.max_retries' => 2]);
    $planned = app(AiPlanner::class)->planAndValidate('retry-test please', $this->map);
    expect($planned['attempts'])->toBeGreaterThan(1);
});
