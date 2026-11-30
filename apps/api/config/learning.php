<?php

return [
    'provider' => env('LEARNING_PROVIDER', 'fixture'),
    'owner_id' => env('FLUENTERA_OWNER_ID'),
    'billing' => env('BILLING_MODE', 'fixture'),
    'sandbox_webhook' => env('RC_SANDBOX_AUTH'),
    'sandbox_app' => env('RC_SANDBOX_APP'),
    'product' => 'fluentera_monthly',
    'allowance' => ['free' => [12, 90], 'subscriber' => [40, 700]],
    'budget' => ['enabled' => env('FIXTURE_QUEUE_ENABLED', true), 'per_request_cents' => 1, 'user_day_cents' => 40, 'user_month_cents' => 200, 'global_day_cents' => 500, 'global_month_cents' => 3000],
];
