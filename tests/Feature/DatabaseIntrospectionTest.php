<?php

declare(strict_types=1);

use AliDev\AiReports\Schema\SchemaScanner;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;

function introspectionMigrate(string $connection): void
{
    Schema::connection($connection)->dropIfExists('introspect_items');
    Schema::connection($connection)->create('introspect_items', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });
}

it('introspects mysql when available', function () {
    if (! env('AI_REPORTS_MYSQL_TEST')) {
        test()->markTestSkipped('MySQL introspection test not enabled');
    }
    Config::set('database.connections.mysql_testing', [
        'driver' => 'mysql',
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => env('DB_PORT', '3306'),
        'database' => env('DB_DATABASE', 'ai_reports'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', 'secret'),
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ]);
    introspectionMigrate('mysql_testing');
    $map = app(SchemaScanner::class)->scan('mysql_testing');
    expect($map->tables)->toHaveKey('introspect_items');
})->group('mysql');

it('introspects postgres when available', function () {
    if (! env('AI_REPORTS_PGSQL_TEST')) {
        test()->markTestSkipped('Postgres introspection test not enabled');
    }
    Config::set('database.connections.pgsql_testing', [
        'driver' => 'pgsql',
        'host' => env('PGSQL_HOST', '127.0.0.1'),
        'port' => env('PGSQL_PORT', '5432'),
        'database' => env('PGSQL_DATABASE', 'ai_reports'),
        'username' => env('PGSQL_USERNAME', 'postgres'),
        'password' => env('PGSQL_PASSWORD', 'secret'),
    ]);
    introspectionMigrate('pgsql_testing');
    $map = app(SchemaScanner::class)->scan('pgsql_testing');
    expect($map->tables)->toHaveKey('introspect_items');
})->group('pgsql');
