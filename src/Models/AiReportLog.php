<?php

declare(strict_types=1);

namespace AliDev\AiReports\Models;

use Illuminate\Database\Eloquent\Model;

class AiReportLog extends Model
{
    protected $table = 'ai_report_logs';

    protected $fillable = [
        'user_id',
        'action',
        'context',
    ];

    protected $casts = [
        'context' => 'array',
    ];
}
