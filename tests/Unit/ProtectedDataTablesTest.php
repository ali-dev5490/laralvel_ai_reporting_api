<?php

declare(strict_types=1);

use AliDev\AiReports\Core\ProtectedDataPolicy;

dataset('blocked-tables', [
    'password_reset_tokens',
    'personal_access_tokens',
    'sessions',
    'failed_jobs',
    'oauth_access_tokens',
    'oauth_clients',
]);

it('blocks locked system tables', function (string $table) {
    expect((new ProtectedDataPolicy)->isTableBlocked($table))->toBeTrue();
})->with('blocked-tables');

it('filters protected columns in output rows', function () {
    $policy = new ProtectedDataPolicy;
    $rows = [['password' => 'x', 'title' => 'ok']];
    $filtered = $policy->filterOutputRows($rows);
    expect($filtered[0]['password'])->toBe('[REDACTED:PROTECTED_COLUMN]');
    expect($filtered[0]['title'])->toBe('ok');
});
