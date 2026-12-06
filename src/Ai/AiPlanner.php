<?php

declare(strict_types=1);

namespace AliDev\AiReports\Ai;

use AliDev\AiReports\Contracts\AiDriverInterface;
use AliDev\AiReports\GraphQL\GraphQlExecutor;
use AliDev\AiReports\GraphQL\SchemaBuilder;
use AliDev\AiReports\Schema\SchemaMap;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiPlanner
{
    public function __construct(
        private readonly AiDriverInterface $driver,
        private readonly TableRanker $ranker,
        private readonly SchemaBuilder $schemaBuilder,
        private readonly GraphQlExecutor $executor,
    ) {}

    /**
     * @return array{plan: array<string, mixed>, result: array<string, mixed>|null, attempts: int}
     */
    public function planAndValidate(string $question, SchemaMap $map, mixed $user = null): array
    {
        $tables = $this->ranker->rank($question, $map);
        $fullSdl = $this->schemaBuilder->toSdl($map);

        $trimmedSdl = $this->trimSdl($fullSdl, $tables);
        $maxRetries = (int) config('ai-reports.ai.max_retries', 2);
        $attempts = 0;
        $lastError = null;
        $plan = [];

        while ($attempts <= $maxRetries) {
            $attempts++;
            try {
                $plan = $this->driver->planReport($question, $trimmedSdl, $tables);
                $query = (string) ($plan['graphql_query'] ?? '');
                if ($query === '') {
                    throw new \RuntimeException('Empty GraphQL query from AI.');
                }

                $result = $this->executor->execute(
                    $map,
                    $query,
                    (array) ($plan['variables'] ?? []),
                    $user,
                );

                if (! empty($result['errors'])) {
                    $lastError = implode('; ', $result['errors']);
                    Log::info('ai-reports: AI plan validation failed, retrying', ['attempt' => $attempts, 'error' => $lastError]);
                    $question .= "\n\nPrevious query failed: {$lastError}. Fix the GraphQL query.";

                    continue;
                }

                return ['plan' => $plan, 'result' => $result, 'attempts' => $attempts];
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                Log::info('ai-reports: AI planner error', ['attempt' => $attempts, 'error' => $lastError]);
                if ($attempts > $maxRetries) {
                    break;
                }
                $question .= "\n\nError: {$lastError}";
            }
        }

        throw new \RuntimeException('AI planning failed after retries: '.($lastError ?? 'unknown'));
    }

    /** @param  list<string>  $tables */
    private function trimSdl(string $sdl, array $tables): string
    {
        $lines = explode("\n", $sdl);
        $keep = [];
        foreach ($lines as $line) {
            foreach ($tables as $t) {
                $studly = Str::studly(Str::singular($t));
                if (stripos($line, $t) !== false || stripos($line, $studly) !== false || str_starts_with(trim($line), 'type Query')) {
                    $keep[] = $line;
                    break;
                }
            }
            if (str_contains($line, 'AggregateRow') || str_contains($line, 'DateFilterInput')) {
                $keep[] = $line;
            }
        }

        return implode("\n", array_unique($keep)) ?: $sdl;
    }
}
