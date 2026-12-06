<?php

declare(strict_types=1);

use AliDev\AiReports\Schema\SchemaMapRepository;
use AliDev\AiReports\Schema\SchemaScanner;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;

beforeEach(function () {
    DemoSeeder::run();
});

it('scans sqlite schema and excludes protected tables and columns', function () {
    $map = app(SchemaScanner::class)->scan('testing');

    expect($map->tables)->toHaveKeys(['users', 'orders', 'payments', 'cities', 'categories']);
    expect($map->tables)->not->toHaveKey('sessions');
    expect($map->tables)->not->toHaveKey('password_reset_tokens');
    expect($map->tables['users']->columns)->not->toHaveKey('password');
    expect($map->tables['payments']->columns)->not->toHaveKey('card_number');
    expect($map->tables['payments']->columns)->not->toHaveKey('cvv');
});

it('caches schema map via ai-reports:scan command', function () {
    $this->artisan('ai-reports:scan --connection=testing')->assertSuccessful();
    $cached = app(SchemaMapRepository::class)->get('testing');
    expect($cached)->not->toBeNull();
    expect($cached->tables)->toHaveKey('orders');
});
