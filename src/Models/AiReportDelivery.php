<?php

declare(strict_types=1);

namespace AliDev\AiReports\Models;

use Illuminate\Database\Eloquent\Model;

class AiReportDelivery extends Model
{
    protected $table = 'ai_report_deliveries';

    protected $fillable = [
        'schedule_id',
        'status',
        'error',
        'row_count',
        'checksum',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];
}
