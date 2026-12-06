<?php

declare(strict_types=1);

use AliDev\AiReports\Core\ProtectedDataPolicy;

beforeEach(fn () => $this->policy = new ProtectedDataPolicy);

it('redacts bcrypt and argon values', function (string $hash) {
    expect($this->policy->filterOutputValue($hash))->toBe('[REDACTED:HASH]');
})->with([
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '$argon2id$v=19$m=65536,t=4,p=1$c2FsdA$hashvalue',
]);

it('redacts encrypted laravel payload shape', function () {
    $v = base64_encode(json_encode(['iv' => 'abc', 'value' => 'def', 'mac' => 'ghi']));
    expect($this->policy->filterOutputValue($v))->toBe('[REDACTED:ENCRYPTED]');
});

it('validates luhn checks', function (string $num, bool $valid) {
    $digits = preg_replace('/\D/', '', $num);
    expect($this->policy->passesLuhn($digits))->toBe($valid);
})->with([
    ['4111111111111111', true],
    ['4000000000000002', true],
    ['4111111111111112', false],
    ['1234567890123456', false],
]);

it('redacts card numbers embedded in text', function () {
    $v = 'paid with card 4111 1111 1111 1111 thanks';
    expect($this->policy->filterOutputValue($v))->toBe('[REDACTED:CARD]');
});

it('allows non-card long numbers failing luhn', function () {
    expect($this->policy->filterOutputValue('Order ref 1234567890123456'))->toBe('Order ref 1234567890123456');
});
