<?php

declare(strict_types=1);

namespace AliDev\AiReports\Services;

use AliDev\AiReports\Models\AiReportLog;

class AuditLogger
{
    /** @param  array<string, mixed>  $context */
    public function log(string $action, array $context = [], ?int $userId = null): void
    {
        AiReportLog::query()->create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'context' => $context,
        ]);
    }
}
