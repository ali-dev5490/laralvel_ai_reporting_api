<?php

declare(strict_types=1);

namespace AliDev\AiReports\Models;

use Illuminate\Database\Eloquent\Model;

class AiReportRuleAudit extends Model
{
    protected $table = 'ai_report_rule_audits';

    protected $fillable = [
        'rule_id',
        'user_id',
        'action',
        'old_values',
        'new_values',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];
}
