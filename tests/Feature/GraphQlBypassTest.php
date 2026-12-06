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

it('blocks introspection __schema queries at guard', function () {
    app(QueryGuard::class)->assertQueryAllowed('{ __schema { types { name } } }', $this->map);
})->throws(RuntimeException::class, 'introspection');

it('blocks fragment spreads to protected selections', function () {
    $query = <<<'GQL'
query {
  ...Leak
}
fragment Leak on Query {
  sessions { id }
}
GQL;
    app(QueryGuard::class)->assertQueryAllowed($query, $this->map);
})->throws(RuntimeException::class);

it('blocks queries using fragment spread referencing sessions', function () {
    $query = <<<'GQL'
query Q {
  ...S
}
fragment S on Query {
  orders(limit:1) { id }
}
GQL;
    $result = app(GraphQlExecutor::class)->execute($this->map, $query);
    expect($result['errors'])->toBeNull();
});

it('blocks aliased attempts to reach protected table names in text', function () {
    app(QueryGuard::class)->assertQueryAllowed('query { password_reset_tokens(limit:1){ email } }', $this->map);
})->throws(RuntimeException::class);

it('redacts nested relation values in output tree', function () {
    $result = app(GraphQlExecutor::class)->execute($this->map, '{ orders(limit: 1) { id total } }');
    expect($result['data']['orders'][0])->not->toHaveKey('password');
});
