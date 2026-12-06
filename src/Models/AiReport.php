<?php

declare(strict_types=1);

namespace AliDev\AiReports\Models;

use Illuminate\Database\Eloquent\Model;

class AiReport extends Model
{
    protected $table = 'ai_reports';

    protected $fillable = [
        'uuid',
        'user_id',
        'question',
        'title',
        'summary',
        'columns',
        'rows',
        'totals',
        'chart_type',
        'meta',
        'graphql_query',
        'graphql_variables',
    ];

    protected $casts = [
        'columns' => 'array',
        'rows' => 'array',
        'totals' => 'array',
        'meta' => 'array',
        'graphql_variables' => 'array',
    ];
}
