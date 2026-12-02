<?php

return [
    'brand_name' => env('APP_NAME', 'Uptoware SpecialCare'),
    'company_name' => 'Uptoware Technologies',
    'demo_mode' => (bool) env('DEMO_MODE', true),
    'subscription_expires_at' => env('SUBSCRIPTION_EXPIRES_AT', null),
    'subscription_grace_days' => (int) env('SUBSCRIPTION_GRACE_DAYS', 5),
    'subscription_warning_days' => (int) env('SUBSCRIPTION_WARNING_DAYS', 15),
];
