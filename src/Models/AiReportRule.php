<?php

declare(strict_types=1);

namespace AliDev\AiReports\Models;

use Illuminate\Database\Eloquent\Model;

class AiReportRule extends Model
{
    protected $table = 'ai_report_rules';

    protected $fillable = [
        'type',
        'target',
        'role',
        'except_role',
        'payload',
        'active',
        'created_by',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];
}
