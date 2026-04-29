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
    | Webhook'и
    |--------------------------------------------------------------------------
    |
    | Унифікований endpoint POST /binotel/webhooks приймає всі типи
    | webhook'ів від Binotel та маршрутизує по полю requestType.
    |
    | Підтримувані requestType:
    |   - apiCallSettings    (синхронний — повертає customerData/routeData/variables)
    |   - apiCallCompleted   (з ретраями Binotel до 7 разів)
    |   - receivedTheCall    (RINGING — real-time)
    |   - answeredTheCall    (взяли слухавку)
    |   - hangupTheCall      (швидкий завершення)
    |   - transferredTheCall (переадресація)
    |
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
        'url'                    => env('BINOTEL_WS_URL', 'wss://ws.binotel.com:9002'),
        'expose_credentials'     => (bool) env('BINOTEL_WS_EXPOSE_CREDENTIALS', false),
        'credentials_route'      => 'binotel/ws-credentials',
        'credentials_middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Опціональна персистенція дзвінків і клієнтів
    |--------------------------------------------------------------------------
    |
    | customer_class / employee_class / pbx_class — повні імена ваших
    | Eloquent-моделей. Якщо вказано, BinotelCall матиме belongsTo-relations:
    |   $call->customer  →  екземпляр App\Models\Customer
    |   $call->employee  →  App\Models\User
    |   $call->pbx       →  App\Models\PbxLine
    |
    | На стороні моделей підключіть трейти:
    |   App\Models\Customer  → use HasBinotelCalls;
    |   App\Models\User      → use CausesBinotelCalls;
    |   App\Models\PbxLine   → use ReceivesBinotelCalls;
    |
    */
    'persistence' => [
        'enabled'            => (bool) env('BINOTEL_PERSIST', false),
        'connection'         => env('BINOTEL_DB_CONNECTION'),
        'table_calls'        => 'binotel_calls',
        'table_call_history' => 'binotel_call_history',
        'table_customers'    => 'binotel_customers',

        'customer_class' => env('BINOTEL_CUSTOMER_CLASS'),
        'employee_class' => env('BINOTEL_EMPLOYEE_CLASS'),
        'pbx_class'      => env('BINOTEL_PBX_CLASS'),

        'resolve' => [
            // Поле моделі customer_class, по якому шукаємо клієнта за номером
            // у webhook'ах. Має містити нормалізований телефон (+380...).
            'customer_phone_column' => 'phone',

            // Поле моделі employee_class, по якому мапимо internalNumber → user.
            'employee_internal_column' => 'binotel_internal_number',

            // Поле моделі pbx_class.
            'pbx_number_column' => 'pbx_number',
        ],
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
