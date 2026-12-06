<?php

declare(strict_types=1);

namespace AliDev\AiReports\Core;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Locked core policy: config and admin rules may only ADD restrictions, never remove these.
 */
final class ProtectedDataPolicy
{
    /** @var list<string> */
    private const BLOCKED_TABLES = [
        'password_reset_tokens',
        'personal_access_tokens',
        'sessions',
        'failed_jobs',
    ];

    /** @var list<string> */
    private const BLOCKED_TABLE_PATTERNS = [
        '/^oauth_/i',
    ];

    /** @var list<string> */
    private const BLOCKED_COLUMN_PATTERNS = [
        '/password/i',
        '/passwd/i',
        '/^hash$/i',
        '/bcrypt/i',
        '/argon/i',
        '/remember_token/i',
        '/secret/i',
        '/api_key/i',
        '/private_key/i',
        '/access_token/i',
        '/api_token/i',
        '/refresh_token/i',
        '/otp/i',
        '/two_factor/i',
        '/2fa/i',
        '/cnic/i',
        '/ssn/i',
        '/passport/i',
        '/national_id/i',
        '/tax_id/i',
        '/nin/i',
        '/card_number/i',
        '/^pan$/i',
        '/cvv/i',
        '/cvc/i',
        '/iban/i',
        '/account_number/i',
        '/expiry/i',
        '/card_exp/i',
    ];

    public function isTableBlocked(string $table, array $additional = []): bool
    {
        $table = strtolower($table);
        $all = array_merge(self::BLOCKED_TABLES, array_map('strtolower', $additional));

        if (in_array($table, $all, true)) {
            return true;
        }

        foreach (self::BLOCKED_TABLE_PATTERNS as $pattern) {
            if (preg_match($pattern, $table)) {
                return true;
            }
        }

        return false;
    }

    public function isColumnBlocked(string $column, array $additional = []): bool
    {
        $column = strtolower($column);
        $all = array_map('strtolower', $additional);

        foreach ($all as $blocked) {
            if ($column === $blocked || Str::endsWith($column, '_'.$blocked)) {
                return true;
            }
        }

        foreach (self::BLOCKED_COLUMN_PATTERNS as $pattern) {
            if (preg_match($pattern, $column)) {
                return true;
            }
        }

        return false;
    }

    public function assertNotUnblockingProtected(string $ruleType, string $target, mixed $value): void
    {
        if ($ruleType !== 'allow' && $ruleType !== 'unblock') {
            return;
        }

        Log::warning('ai-reports: rejected attempt to unblock protected data', [
            'rule_type' => $ruleType,
            'target' => $target,
            'value' => $value,
        ]);

        throw new \InvalidArgumentException(
            'Protected data cannot be unblocked. Core policy is locked; only deny/mask rules are permitted.'
        );
    }

    public function filterOutputValue(mixed $value, string $context = ''): mixed
    {
        if ($context !== '' && $this->isColumnBlocked($context)) {
            $this->logRedaction('protected_column', $context);

            return '[REDACTED:PROTECTED_COLUMN]';
        }

        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        if ($this->looksLikeNationalId($value)) {
            $this->logRedaction('national_id', $context);

            return '[REDACTED:NATIONAL_ID]';
        }

        if ($this->looksLikeCvv($value, $context)) {
            $this->logRedaction('cvv', $context);

            return '[REDACTED:CVV]';
        }

        if ($this->looksLikeIban($value)) {
            $this->logRedaction('iban', $context);

            return '[REDACTED:IBAN]';
        }

        if ($this->looksLikeBcryptOrArgon($value)) {
            $this->logRedaction('hash', $context);

            return '[REDACTED:HASH]';
        }

        if ($this->looksLikeLaravelEncrypted($value)) {
            $this->logRedaction('encrypted', $context);

            return '[REDACTED:ENCRYPTED]';
        }

        if ($this->looksLikeJwtOrToken($value)) {
            $this->logRedaction('token', $context);

            return '[REDACTED:TOKEN]';
        }

        if ($this->looksLikeCardNumber($value)) {
            $this->logRedaction('card', $context);

            return '[REDACTED:CARD]';
        }

        return $value;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function filterOutputRows(array $rows): array
    {
        return array_map(function (array $row): array {
            $filtered = [];
            foreach ($row as $key => $value) {
                if ($this->isColumnBlocked((string) $key)) {
                    $filtered[$key] = '[REDACTED:PROTECTED_COLUMN]';
                } elseif (is_array($value)) {
                    $filtered[$key] = $this->filterOutputRows([$value])[0];
                } else {
                    $filtered[$key] = $this->filterOutputValue($value, (string) $key);
                }
            }

            return $filtered;
        }, $rows);
    }

    public function looksLikeBcryptOrArgon(string $value): bool
    {
        return (bool) preg_match('/^\$2[ayb]\$\d{2}\$/', $value)
            || str_starts_with($value, '$argon2');
    }

    public function looksLikeLaravelEncrypted(string $value): bool
    {
        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }

        $json = json_decode($decoded, true);

        return is_array($json)
            && isset($json['iv'], $json['value'], $json['mac']);
    }

    public function looksLikeJwtOrToken(string $value): bool
    {
        if (strlen($value) < 32) {
            return false;
        }

        if (preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $value)) {
            return true;
        }

        return (bool) preg_match('/^[a-z]{2,10}_[A-Za-z0-9]{20,}$/', $value);
    }

    public function looksLikeCardNumber(string $value): bool
    {
        $digits = preg_replace('/\D/', '', $value);
        if ($digits === null || strlen($digits) < 13 || strlen($digits) > 19) {
            return false;
        }

        return $this->passesLuhn($digits);
    }

    public function passesLuhn(string $digits): bool
    {
        $sum = 0;
        $len = strlen($digits);
        $parity = $len % 2;

        for ($i = 0; $i < $len; $i++) {
            $d = (int) $digits[$i];
            if ($i % 2 === $parity) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
        }

        return $sum % 10 === 0;
    }

    public function looksLikeCvv(string $value, string $context = ''): bool
    {
        if ($context !== '' && preg_match('/cvv|cvc|security_code/i', $context)) {
            return (bool) preg_match('/^\d{3,4}$/', trim($value));
        }

        return (bool) preg_match('/^\d{3,4}$/', trim($value)) && preg_match('/cvv|cvc|security/i', $context);
    }

    public function looksLikeNationalId(string $value): bool
    {
        if (preg_match('/^\d{5}-\d{7}-\d$/', $value)) {
            return true;
        }

        return (bool) preg_match('/^\d{3}-\d{2}-\d{4}$/', $value);
    }

    public function looksLikeIban(string $value): bool
    {
        $normalized = strtoupper(preg_replace('/\s+/', '', $value) ?? '');

        return (bool) preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $normalized);
    }

    /** @return list<string> */
    public function blockedTableNames(): array
    {
        return self::BLOCKED_TABLES;
    }

    private function logRedaction(string $kind, string $context): void
    {
        Log::info('ai-reports: output redaction applied', [
            'kind' => $kind,
            'context' => $context,
        ]);
    }
}
