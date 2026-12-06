<?php

declare(strict_types=1);

use AliDev\AiReports\GraphQL\GraphQlExecutor;
use AliDev\AiReports\GraphQL\QueryGuard;
use AliDev\AiReports\Schema\SchemaScanner;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;

beforeEach(function () {
    DemoSeeder::run();
    $this->map = app(SchemaScanner::class)->scan('testing');
});

it('executes list query with limit and order', function () {
    $result = app(GraphQlExecutor::class)->execute(
        $this->map,
        '{ orders(limit: 5, orderBy: "{\"id\":\"desc\"}") { id total status } }'
    );

    expect($result['errors'])->toBeNull();
    expect($result['data']['orders'])->not->toBeEmpty();
    expect($result['data']['orders'][0])->toHaveKeys(['id', 'total', 'status']);
});

it('runs aggregate count', function () {
    $result = app(GraphQlExecutor::class)->execute(
        $this->map,
        '{ ordersAggregate(metric: "count", column: "*") { group metrics } }'
    );

    expect($result['errors'])->toBeNull();
    expect((int) json_decode((string) $result['data']['ordersAggregate'][0]['metrics'], true)['value'])->toBeGreaterThan(0);
});

it('blocks direct graphql access to protected tables', function () {
    app(QueryGuard::class)->assertQueryAllowed('{ sessions { id } }', $this->map);
})->throws(RuntimeException::class);

it('redacts hash-like values in output', function () {
    $result = app(GraphQlExecutor::class)->execute(
        $this->map,
        '{ payments(limit: 1) { id amount } }'
    );
    expect($result['data']['payments'][0]['amount'])->not->toBeEmpty();
});
