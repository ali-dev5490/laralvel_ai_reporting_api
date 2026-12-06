<?php

declare(strict_types=1);

namespace AliDev\AiReports\Ai\Drivers;

use AliDev\AiReports\Contracts\AiDriverInterface;

class NullAiDriver implements AiDriverInterface
{
    public function planReport(string $question, string $schemaSdl, array $relevantTables): array
    {
        throw new \RuntimeException('AI driver is disabled (null).');
    }
}
