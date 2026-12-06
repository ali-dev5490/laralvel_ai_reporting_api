<?php

declare(strict_types=1);

namespace AliDev\AiReports\Rules;

use AliDev\AiReports\Core\ProtectedDataPolicy;
use AliDev\AiReports\Models\AiReportRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Log;

class RuleEngine
{
    /** @var list<AiReportRule>|null */
    private ?array $cachedRules = null;

    public function __construct(
        private readonly ProtectedDataPolicy $protectedDataPolicy,
    ) {}

    public function refresh(): void
    {
        $this->cachedRules = null;
    }

    /** @return list<AiReportRule> */
    public function rules(): array
    {
        if ($this->cachedRules === null) {
            $this->cachedRules = AiReportRule::query()->where('active', true)->orderBy('id')->get()->all();
        }

        return $this->cachedRules;
    }

    public function assertTableAllowed(string $table, mixed $user = null): void
    {
        foreach ($this->rules() as $rule) {
            if ($rule->type !== 'block_table') {
                continue;
            }
            if (strtolower($rule->target) !== strtolower($table)) {
                continue;
            }
            if ($rule->except_role && $this->userHasRole($user, $rule->except_role)) {
                continue;
            }
            Log::warning('ai-reports: admin rule blocked table', ['table' => $table, 'rule' => $rule->id]);
            throw new \RuntimeException("Table [{$table}] is blocked by admin policy.");
        }
    }

    public function assertColumnAllowed(string $target, mixed $user = null): void
    {
        [$table, $column] = array_pad(explode('.', $target, 2), 2, null);

        foreach ($this->rules() as $rule) {
            if ($rule->type === 'block_column') {
                $matches = $column
                    ? strtolower("{$table}.{$column}") === strtolower($rule->target)
                    : strtolower($target) === strtolower($rule->target);
                if ($matches) {
                    throw new \RuntimeException("Column [{$target}] is blocked by admin policy.");
                }
            }

            if ($rule->type === 'deny_api_access' && $this->ruleAppliesToUser($rule, $user)) {
                throw new \RuntimeException('API access denied for your role.');
            }
        }
    }

    public function applyRowScope(Builder $query, string $table, mixed $user = null): void
    {
        foreach ($this->rules() as $rule) {
            if ($rule->type !== 'row_scope') {
                continue;
            }
            if (! str_starts_with($rule->target, $table.'.')) {
                continue;
            }
            if ($rule->role && ! $this->userHasRole($user, $rule->role)) {
                continue;
            }
            $payload = json_decode($rule->payload ?? '{}', true);
            if (is_array($payload)) {
                foreach ($payload as $col => $val) {
                    $query->where($col, $val);
                }
            }
        }
    }

    public function applyMaxRows(int $limit, mixed $user = null): int
    {
        foreach ($this->rules() as $rule) {
            if ($rule->type === 'max_rows' && $this->ruleAppliesToUser($rule, $user)) {
                $max = (int) ($rule->payload ?? $limit);
                $limit = min($limit, $max);
            }
        }

        return $limit;
    }

    public function maskValue(string $table, string $column, mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        foreach ($this->rules() as $rule) {
            if ($rule->type !== 'mask_column') {
                continue;
            }
            if (strtolower($rule->target) !== strtolower("{$table}.{$column}")) {
                continue;
            }
            $pattern = $rule->payload ?? '****';
            if (strlen($value) <= 4) {
                return $pattern;
            }

            return substr($value, 0, 2).str_repeat('*', max(3, strlen($value) - 4)).substr($value, -2);
        }

        return $value;
    }

    public function assertTimeWindow(mixed $user = null): void
    {
        foreach ($this->rules() as $rule) {
            if ($rule->type !== 'time_window') {
                continue;
            }
            if (! $this->ruleAppliesToUser($rule, $user)) {
                continue;
            }
            $payload = json_decode($rule->payload ?? '{}', true);
            if (! is_array($payload)) {
                continue;
            }
            $tz = $payload['timezone'] ?? config('app.timezone');
            $now = now()->timezone($tz);
            $start = $payload['start'] ?? '00:00';
            $end = $payload['end'] ?? '23:59';
            $time = $now->format('H:i');
            if ($time < $start || $time > $end) {
                throw new \RuntimeException('Access outside allowed time window.');
            }
        }
    }

    public function assertApiAccess(mixed $user = null): void
    {
        foreach ($this->rules() as $rule) {
            if ($rule->type === 'deny_api_access' && $this->ruleAppliesToUser($rule, $user)) {
                throw new \RuntimeException('API access denied for your role.');
            }
        }
    }

    public function validateRulePayload(string $type, string $target, ?string $payload): void
    {
        $this->protectedDataPolicy->assertNotUnblockingProtected($type, $target, $payload);

        if (in_array($type, ['allow', 'unblock'], true)) {
            throw new \InvalidArgumentException('Allow rules are not permitted.');
        }

        $allowed = ['block_table', 'block_column', 'mask_column', 'row_scope', 'deny_api_access', 'max_rows', 'time_window'];
        if (! in_array($type, $allowed, true)) {
            throw new \InvalidArgumentException("Unknown rule type [{$type}].");
        }
    }

    private function userHasRole(mixed $user, ?string $role): bool
    {
        if ($user === null || $role === null) {
            return false;
        }

        $roles = data_get($user, 'roles', data_get($user, 'role'));

        if (is_string($roles)) {
            return $roles === $role;
        }

        if (is_array($roles)) {
            return in_array($role, $roles, true);
        }

        return false;
    }

    private function ruleAppliesToUser(AiReportRule $rule, mixed $user): bool
    {
        if ($rule->role === null) {
            return true;
        }

        return $this->userHasRole($user, $rule->role);
    }
}
