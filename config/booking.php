<?php

return [
    'phone_test_code' => env('PHONE_TEST_CODE', '0000'),

    'days_ahead' => 14,

    'webhook_url' => env('WEBHOOK_URL'),
    'webhook_secret' => env('WEBHOOK_SECRET', ''),
];
