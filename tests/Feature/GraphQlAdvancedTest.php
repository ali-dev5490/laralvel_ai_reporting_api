<?php

declare(strict_types=1);

use AliDev\AiReports\GraphQL\GraphQlExecutor;
use AliDev\AiReports\Schema\SchemaScanner;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    DemoSeeder::run();
    $this->map = app(SchemaScanner::class)->scan('testing');
});

it('applies date filter last_n_days preset', function () {
    DB::table('orders')->update(['created_at' => now()->subDays(2)]);
    $q = '{ orders(limit: 10, dateFilter: {preset: "last_n_days", days: 7, column: "created_at"}) { id } }';
    $result = app(GraphQlExecutor::class)->execute($this->map, $q);
    expect($result['errors'])->toBeNull();
    expect($result['data']['orders'])->not->toBeEmpty();
});

it('applies this_month and between presets', function () {
    foreach (['this_month', 'between'] as $preset) {
        $args = $preset === 'between'
            ? '{preset:"between",from:"2000-01-01",to:"2099-12-31",column:"created_at"}'
            : '{preset:"'.$preset.'",column:"created_at"}';
        $result = app(GraphQlExecutor::class)->execute($this->map, "{ orders(limit:1, dateFilter: {$args}) { id } }");
        expect($result['errors'])->toBeNull();
    }
});

it('supports aggregate sum with groupBy', function () {
    $result = app(GraphQlExecutor::class)->execute(
        $this->map,
        '{ ordersAggregate(metric: "count", column: "*", groupBy: ["status"]) { group metrics } }'
    );
    expect($result['errors'])->toBeNull();
    expect($result['data']['ordersAggregate'][0]['group'])->toContain('completed');
});

it('enforces configured row limit ceiling', function () {
    config(['ai-reports.limits.max_row_limit' => 1]);
    $result = app(GraphQlExecutor::class)->execute($this->map, '{ orders(limit: 99) { id } }');
    expect(count($result['data']['orders']))->toBeLessThanOrEqual(1);
});
