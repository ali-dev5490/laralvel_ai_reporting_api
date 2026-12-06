<?php

declare(strict_types=1);

return [
    'connection' => env('AI_REPORTS_CONNECTION', null),

    'ai' => [
        'driver' => env('AI_REPORTS_DRIVER', 'fake'),
        'model' => env('AI_REPORTS_MODEL', 'gpt-4o-mini'),
        'max_retries' => (int) env('AI_REPORTS_AI_RETRIES', 2),
        'send_row_samples' => (bool) env('AI_REPORTS_SEND_ROW_SAMPLES', false),
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        ],
        'anthropic' => [
            'api_key' => env('ANTHROPIC_API_KEY'),
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
        ],
        'ollama' => [
            'base_url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'),
        ],
    ],

    'schema' => [
        'cache_key' => 'ai-reports:schema-map',
        'cache_ttl' => 3600,
        'include_tables' => [],
        'exclude_tables' => [],
        'table_descriptions' => [],
        'column_descriptions' => [],
        'relations' => [],
    ],

    'limits' => [
        'graphql_max_depth' => 5,
        'graphql_max_complexity' => 120,
        'default_row_limit' => 500,
        'max_row_limit' => 2000,
        'query_timeout_seconds' => 30,
    ],

    'routes' => [
        'prefix' => 'api/ai-reports',
        'middleware' => ['api', 'auth:sanctum', 'throttle:60,1'],
        'graphql_path' => '/graphql/ai-reports',
        'graphql_middleware' => ['api', 'auth:sanctum', 'throttle:30,1'],
    ],

    'schedules' => [
        'default_timezone' => 'Asia/Karachi',
        'allowed_recipient_domains' => [],
        'max_recipients' => 10,
        'signed_url_ttl_minutes' => 1440,
        'attachment_size_limit_bytes' => 5_242_880,
    ],

    'protected_data' => [
        'additional_blocked_tables' => [],
        'additional_blocked_columns' => [],
        'additional_masked_columns' => [],
    ],

    'scope_hook' => null,
];
