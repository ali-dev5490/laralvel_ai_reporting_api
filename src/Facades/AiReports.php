<?php

declare(strict_types=1);

namespace AliDev\AiReports\Facades;

use AliDev\AiReports\Services\AiReportService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array ask(string $question, ?string $connection = null, mixed $user = null)
 * @method static array rerun(\AliDev\AiReports\Models\AiReport $report, mixed $user = null)
 */
class AiReports extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AiReportService::class;
    }
}
