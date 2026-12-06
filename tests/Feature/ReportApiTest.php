<?php

declare(strict_types=1);

use AliDev\AiReports\Models\AiReport;
use AliDev\AiReports\Tests\Fixtures\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    DemoSeeder::run();
    Storage::fake('local');
    $this->user = (object) ['id' => 1, 'is_admin' => false];
});

it('creates report via ask command and api query', function () {
    $this->artisan('ai-reports:scan --connection=testing')->assertSuccessful();

    $response = $this->postJson('/api/ai-reports/query', [
        'question' => 'List orders in Karachi',
    ]);

    $response->assertOk();
    $response->assertJsonStructure(['id', 'title', 'rows', 'columns', 'meta']);
    expect(AiReport::count())->toBe(1);
});

it('fetches report by id and reruns', function () {
    $this->artisan('ai-reports:scan --connection=testing')->assertSuccessful();
    $ask = $this->postJson('/api/ai-reports/query', ['question' => 'weekly sales report']);
    $id = $ask->json('id');

    $this->getJson("/api/ai-reports/{$id}")->assertOk();
    $this->postJson("/api/ai-reports/{$id}/rerun")->assertOk();
});

it('returns schema explorer payload', function () {
    $this->artisan('ai-reports:scan --connection=testing')->assertSuccessful();
    $this->getJson('/api/ai-reports/schema')->assertOk()->assertJsonStructure(['tables', 'graphql_sdl']);
});
