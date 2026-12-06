<?php

declare(strict_types=1);

use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    DemoSeeder::run();
    $this->artisan('ai-reports:scan --connection=testing')->assertSuccessful();
});

it('validates query endpoint requires question', function () {
    $this->postJson('/api/ai-reports/query', [])->assertStatus(422);
});

it('validates export format enum', function () {
    $this->postJson('/api/ai-reports/query', [
        'question' => 'orders',
        'format' => 'docx',
    ])->assertStatus(422);
});

it('routes use configured api prefix', function () {
    expect(Route::has('ai-reports.query'))->toBeTrue();
    expect(Route::has('ai-reports.schema'))->toBeTrue();
});
