<?php

declare(strict_types=1);

use AliDev\AiReports\Core\ProtectedDataPolicy;

it('detects bcrypt and argon hashes', function () {
    $policy = new ProtectedDataPolicy;
    expect($policy->looksLikeBcryptOrArgon('$2y$10$abcdefghijklmnopqrstuu'))->toBeTrue();
    expect($policy->looksLikeBcryptOrArgon('$argon2id$v=19$m=65536'))->toBeTrue();
});

it('detects laravel encrypted payloads', function () {
    $policy = new ProtectedDataPolicy;
    $payload = base64_encode(json_encode(['iv' => 'x', 'value' => 'y', 'mac' => 'z']));
    expect($policy->looksLikeLaravelEncrypted($payload))->toBeTrue();
});

it('detects luhn card numbers', function () {
    $policy = new ProtectedDataPolicy;
    expect($policy->passesLuhn('4111111111111111'))->toBeTrue();
    expect($policy->looksLikeCardNumber('4111 1111 1111 1111'))->toBeTrue();
});

it('blocks protected tables and columns', function () {
    $policy = new ProtectedDataPolicy;
    expect($policy->isTableBlocked('sessions'))->toBeTrue();
    expect($policy->isTableBlocked('oauth_clients'))->toBeTrue();
    expect($policy->isColumnBlocked('password'))->toBeTrue();
    expect($policy->isColumnBlocked('user_api_key'))->toBeTrue();
});

it('rejects allow unblock rule attempts', function () {
    $policy = new ProtectedDataPolicy;
    $policy->assertNotUnblockingProtected('allow', 'users.password', null);
})->throws(InvalidArgumentException::class);

it('redacts sensitive output values', function () {
    $policy = new ProtectedDataPolicy;
    $hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    expect($policy->filterOutputValue($hash))->toBe('[REDACTED:HASH]');
});
