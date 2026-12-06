<?php

declare(strict_types=1);

namespace AliDev\AiReports\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiReportSchedule extends Model
{
    protected $table = 'ai_report_schedules';

    protected $fillable = [
        'user_id',
        'ai_report_id',
        'frequency',
        'day_of_week',
        'day_of_month',
        'last_day_of_month',
        'time',
        'timezone',
        'recipients',
        'format',
        'active',
        'skip_if_empty',
        'only_if_changed',
        'next_run_at',
    ];

    protected $casts = [
        'recipients' => 'array',
        'active' => 'boolean',
        'skip_if_empty' => 'boolean',
        'only_if_changed' => 'boolean',
        'last_day_of_month' => 'boolean',
        'next_run_at' => 'datetime',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(AiReport::class, 'ai_report_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(AiReportDelivery::class, 'schedule_id');
    }
}
