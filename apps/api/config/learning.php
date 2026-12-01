<?php

return [
    'provider' => env('LEARNING_PROVIDER', 'fixture'),
    'ai' => ['approved' => env('AI_LIVE_APPROVED', false), 'total_cents' => (int) env('AI_APPROVED_TOTAL_CENTS', 0),
        'model' => env('AI_MODEL', 'gpt-5.4-mini-2026-03-17'), 'key' => env('OPENAI_API_KEY')],
    'owner_id' => env('FLUENTERA_OWNER_ID'),
    'billing' => env('BILLING_MODE', 'fixture'),
    'sandbox_webhook' => env('RC_SANDBOX_AUTH'),
    'sandbox_app' => env('RC_SANDBOX_APP'),
    'product' => 'fluentera_monthly',
    'allowance' => ['free' => [12, 90], 'subscriber' => [40, 700]],
    'budget' => ['enabled' => env('FIXTURE_QUEUE_ENABLED', true), 'per_request_cents' => 1, 'user_day_cents' => (int) env('AI_USER_DAY_CENTS', 40), 'user_month_cents' => (int) env('AI_USER_MONTH_CENTS', 200), 'global_day_cents' => (int) env('AI_GLOBAL_DAY_CENTS', 500), 'global_month_cents' => (int) env('AI_GLOBAL_MONTH_CENTS', 3000)],
];
