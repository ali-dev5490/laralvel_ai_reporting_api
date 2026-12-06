<?php

declare(strict_types=1);

namespace AliDev\AiReports\Contracts;

interface AiDriverInterface
{
    /**
     * @param  list<string>  $relevantTables
     * @return array{graphql_query: string, variables: array<string, mixed>, report_spec: array<string, mixed>, summary?: string}
     */
    public function planReport(string $question, string $schemaSdl, array $relevantTables): array;
}
