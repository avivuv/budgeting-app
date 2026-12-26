<?php

return [
    'token' => env('TELEGRAM_BOT_TOKEN', ''),
    'username' => ltrim(trim((string) env('TELEGRAM_BOT_USERNAME', '')), '@'),
    'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET', ''),
    'webhook_url' => env('TELEGRAM_WEBHOOK_URL'),
    'queue' => env('TELEGRAM_QUEUE', 'telegram'),
    'timeout' => 35,
];
