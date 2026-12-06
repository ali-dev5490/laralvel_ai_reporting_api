<?php

declare(strict_types=1);

use AliDev\AiReports\Core\ProtectedDataPolicy;

dataset('blocked-columns', [
    'password',
    'user_password',
    'hashed_password',
    'remember_token',
    'api_key',
    'stripe_secret',
    'private_key',
    'access_token',
    'api_token',
    'refresh_token',
    'otp_code',
    'two_factor_secret',
    'cnic',
    'national_id',
    'ssn',
    'passport_number',
    'card_number',
    'pan',
    'cvv',
    'cvc',
    'iban',
    'account_number',
    'card_expiry',
]);

it('blocks sensitive column name patterns', function (string $column) {
    expect((new ProtectedDataPolicy)->isColumnBlocked($column))->toBeTrue();
})->with('blocked-columns');

it('allows benign column names', function (string $column) {
    expect((new ProtectedDataPolicy)->isColumnBlocked($column))->toBeFalse();
})->with(['title', 'price', 'city_id', 'created_at', 'status']);
