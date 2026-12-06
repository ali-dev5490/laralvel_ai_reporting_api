<?php

declare(strict_types=1);

use AliDev\AiReports\Core\ProtectedDataPolicy;

it('redacts cvv and cnic via column context on filterOutputValue', function () {
    $policy = new ProtectedDataPolicy;

    expect($policy->filterOutputValue('737', 'cvv'))->toBe('[REDACTED:PROTECTED_COLUMN]');
    expect($policy->filterOutputValue('42101-1234567-1', 'cnic'))->toBe('[REDACTED:PROTECTED_COLUMN]');
});

it('redacts national id patterns even without column block match', function () {
    $policy = new ProtectedDataPolicy;

    expect($policy->filterOutputValue('42101-1234567-1', 'note'))->toBe('[REDACTED:NATIONAL_ID]');
    expect($policy->filterOutputValue('123-45-6789', 'note'))->toBe('[REDACTED:NATIONAL_ID]');
});

it('redacts iban values', function () {
    $policy = new ProtectedDataPolicy;

    expect($policy->filterOutputValue('PK36SCBL0000001123456702', 'bank_ref'))->toBe('[REDACTED:IBAN]');
});

it('redacts api_token column names', function () {
    $policy = new ProtectedDataPolicy;

    expect($policy->filterOutputValue('demo_api_token_redacted_not_a_real_secret', 'api_token'))
        ->toBe('[REDACTED:PROTECTED_COLUMN]');
});

it('never leaves card numbers in row output', function () {
    $policy = new ProtectedDataPolicy;
    $rows = $policy->filterOutputRows([
        ['card_number' => '4111111111111111', 'cvv' => '727', 'title' => 'ok'],
    ]);

    expect($rows[0]['card_number'])->toBe('[REDACTED:PROTECTED_COLUMN]')
        ->and($rows[0]['cvv'])->toBe('[REDACTED:PROTECTED_COLUMN]')
        ->and($rows[0]['title'])->toBe('ok');
});
