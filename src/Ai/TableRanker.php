<?php

declare(strict_types=1);

namespace AliDev\AiReports\Ai;

use AliDev\AiReports\Schema\SchemaMap;

class TableRanker
{
    public function rank(string $question, SchemaMap $map, int $limit = 5): array
    {
        $tokens = $this->tokenize($question);
        $scores = [];

        foreach ($map->tables as $name => $table) {
            if (str_starts_with(strtolower($name), 'ai_report_')) {
                continue;
            }
            $hay = strtolower($name.' '.($table->description ?? '').' '.implode(' ', array_keys($table->columns)));
            $score = 0;
            foreach ($tokens as $token) {
                if ($token === '') {
                    continue;
                }
                if (str_contains($hay, $token)) {
                    $score += strlen($token) > 4 ? 3 : 1;
                }
            }
            $scores[$name] = $score;
        }

        arsort($scores);
        $top = array_slice(array_keys(array_filter($scores, fn ($s) => $s > 0)), 0, $limit);

        if ($top === []) {
            $top = array_slice(array_keys($map->tables), 0, min($limit, count($map->tables)));
        }

        return $top;
    }

    /** @return list<string> */
    private function tokenize(string $question): array
    {
        $q = strtolower(preg_replace('/[^a-z0-9_\s]/', ' ', $question) ?? $question);

        return array_values(array_filter(explode(' ', $q)));
    }
}
