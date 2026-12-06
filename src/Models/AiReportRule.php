<?php

declare(strict_types=1);

namespace AliDev\AiReports\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $type
 * @property string $target
 * @property string|null $role
 * @property string|null $except_role
 * @property string|null $payload
 * @property bool $active
 */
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
