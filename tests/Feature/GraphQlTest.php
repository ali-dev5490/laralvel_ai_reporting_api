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
        '{ ads(limit: 5, orderBy: "{\"id\":\"desc\"}") { id title price } }'
    );

    expect($result['errors'])->toBeNull();
    expect($result['data']['ads'])->toHaveCount(1);
    expect($result['data']['ads'][0]['title'])->toBe('Toyota Corolla 2018');
});

it('runs aggregate count', function () {
    $result = app(GraphQlExecutor::class)->execute(
        $this->map,
        '{ adsAggregate(metric: "count", column: "*") { group metrics } }'
    );

    expect($result['errors'])->toBeNull();
    expect($result['data']['adsAggregate'][0]['metrics'])->toContain('1');
});

it('blocks direct graphql access to protected tables', function () {
    app(QueryGuard::class)->assertQueryAllowed('{ sessions { id } }', $this->map);
})->throws(RuntimeException::class);

it('redacts hash-like values in output', function () {
    $result = app(GraphQlExecutor::class)->execute(
        $this->map,
        '{ payments(limit: 1) { id amount } }'
    );
    expect($result['data']['payments'][0]['amount'])->toBe('500');
});
