<?php

declare(strict_types=1);

use AliDev\AiReports\Ai\TableRanker;
use AliDev\AiReports\Schema\SchemaScanner;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;

it('ranks ads above ai meta tables for ad questions', function () {
    DemoSeeder::run();
    $map = app(SchemaScanner::class)->scan('testing');
    $ranked = app(TableRanker::class)->rank('show orders by city', $map);
    expect($ranked[0])->toBe('orders');
});
