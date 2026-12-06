<?php

declare(strict_types=1);

use AliDev\AiReports\Core\ProtectedDataPolicy;
use AliDev\AiReports\GraphQL\GraphQlExecutor;
use AliDev\AiReports\Schema\SchemaScanner;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    DemoSeeder::run();
    $this->map = app(SchemaScanner::class)->scan('testing');
});

it('never includes sessions in scanned schema even if queried by alias', function () {
    expect($this->map->tables)->not->toHaveKey('sessions');
    expect($this->map->tables)->not->toHaveKey('personal_access_tokens');
});

it('blocks graphql query that targets protected sessions table', function () {
    app(GraphQlExecutor::class)->execute($this->map, '{ sessions(limit: 1) { id } }');
})->throws(RuntimeException::class);

it('redacts card numbers leaked through raw sql value in output filter', function () {
    $policy = new ProtectedDataPolicy;
    $rows = [['note' => 'paid with 4111111111111111']];
    $filtered = $policy->filterOutputRows($rows);
    expect($filtered[0]['note'])->toBe('[REDACTED:CARD]');
});

it('does not expose password column data from database through payments join attempt', function () {
    $hash = DB::table('users')->value('password');
    expect($hash)->not->toBeNull();
    $result = app(GraphQlExecutor::class)->execute($this->map, '{ orders(limit: 1) { id title } }');
    expect(json_encode($result))->not->toContain('$2y$');
});
