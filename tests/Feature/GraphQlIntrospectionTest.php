<?php

declare(strict_types=1);

use AliDev\AiReports\GraphQL\GraphQlExecutor;
use AliDev\AiReports\Schema\SchemaScanner;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;

beforeEach(function () {
    DemoSeeder::run();
    $this->map = app(SchemaScanner::class)->scan('testing');
});

it('rejects standard introspection query', function () {
    app(GraphQlExecutor::class)->execute($this->map, 'query IntrospectionQuery { __schema { queryType { name } } }');
})->throws(RuntimeException::class, 'introspection');
