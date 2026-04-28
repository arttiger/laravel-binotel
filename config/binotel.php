<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Авторизаційні дані
    |--------------------------------------------------------------------------
    |
    | Отримуються через support@binotel.ua. У production-коді вказуйте через
    | змінні середовища, ніколи не комітьте у репозиторій.
    |
    */
    'credentials' => [
        'key'    => env('BINOTEL_KEY'),
        'secret' => env('BINOTEL_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP-клієнт (REST API)
    |--------------------------------------------------------------------------
    */
    'http' => [
        'base_url' => env('BINOTEL_BASE_URL', 'https://api.binotel.com/api/4.0/'),
        'timeout'  => (int) env('BINOTEL_HTTP_TIMEOUT', 10),
        'retry'    => [
            'times'    => (int) env('BINOTEL_HTTP_RETRY_TIMES', 3),
            'sleep_ms' => (int) env('BINOTEL_HTTP_RETRY_SLEEP', 200),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook'и (api-call-settings, api-call-completed)
    |--------------------------------------------------------------------------
    */
    'webhooks' => [
        'enabled'      => (bool) env('BINOTEL_WEBHOOKS_ENABLED', true),
        'route_prefix' => env('BINOTEL_WEBHOOK_PREFIX', 'binotel/webhooks'),
        'route_name'   => 'binotel.',
        'middleware'   => ['api'],
        'verify_ip'    => (bool) env('BINOTEL_VERIFY_IP', true),
        'allowed_ips'  => null, // null => вшита whitelist (див. VerifyBinotelSource)
    ],

    /*
    |--------------------------------------------------------------------------
    | WebSocket (real-time події у браузер)
    |--------------------------------------------------------------------------
    */
    'websocket' => [
        'url'               => env('BINOTEL_WS_URL', 'wss://ws.binotel.com:9002'),
        'expose_credentials' => (bool) env('BINOTEL_WS_EXPOSE_CREDENTIALS', false),
        'credentials_route' => 'binotel/ws-credentials',
        'credentials_middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Опціональна персистенція дзвінків і клієнтів
    |--------------------------------------------------------------------------
    */
    'persistence' => [
        'enabled'         => (bool) env('BINOTEL_PERSIST', false),
        'connection'      => env('BINOTEL_DB_CONNECTION'),
        'table_calls'     => 'binotel_calls',
        'table_customers' => 'binotel_customers',
    ],

    /*
    |--------------------------------------------------------------------------
    | Логування
    |--------------------------------------------------------------------------
    */
    'logging' => [
        'channel' => env('BINOTEL_LOG_CHANNEL', config('logging.default', 'stack')),
        'enabled' => (bool) env('BINOTEL_LOG_ENABLED', true),
    ],
];
