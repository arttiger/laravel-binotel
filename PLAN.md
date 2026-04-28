# План: Laravel-пакет для роботи з Binotel API 4.0

## Context

Потрібно створити повноцінний Laravel-пакет, який інкапсулює Binotel API 4.0 для:

1. **Здійснення вихідних дзвінків** з Laravel-сайту (REST API: `calls/*`).
2. **Прийому/обробки вхідних дзвінків** через два webhook-механізми Binotel:
   - `api-call-settings` — синхронний хук на момент дзвінка (CRM lookup, маршрутизація, IVR-змінні).
   - `api-call-completed` — асинхронна нотифікація про завершений дзвінок (з ретраями до 7 разів за 38 годин).
3. **Real-time моніторингу** через WebSocket (`wss://ws.binotel.com:9002`) — бровзерний JS-клієнт із helper'ами на PHP-стороні.
4. **CRM-операцій** (контакти, лейбли) та **статистики** (історія, записи розмов).

Орієнтири:
- Стек: **PHP 8.4** + **Laravel 12** і **Laravel 13** (matrix-CI).
- Webhook'и: routes + Events + Listeners.
- Опціональні Eloquent-моделі + міграції (через config-flag).
- WebSocket: лише JS-клієнт у браузері + Reverb/Echo (PHP-сторона видає credentials/helpers, без long-running daemon).
- Тести: **PHPUnit 11** + GitHub Actions matrix.

Вихідні джерела: `doc-tmp/doc.html` (повна HTML-документація) + `doc-tmp/binotel-api-4.0.0-samples/` (офіційні приклади). Базовий URL: `https://api.binotel.com/api/4.0/`. Аутентифікація: `key`+`secret` у тілі JSON-запиту. Усі endpoint'и — `POST`.

---

## Запропонована структура пакета

Назва: **`binotel/laravel-binotel`**. Робочий root — `/Users/vfarylevych/Developer/github/binotel-api/`.

```
binotel-api/
├── composer.json
├── phpunit.xml.dist
├── pint.json                       # Laravel Pint конфіг
├── phpstan.neon.dist               # Larastan level 8
├── README.md
├── CHANGELOG.md
├── LICENSE.md
├── .github/workflows/
│   ├── tests.yml                   # matrix: PHP 8.4 × Laravel 12, 13
│   └── static-analysis.yml         # Pint + Larastan
├── config/
│   └── binotel.php                 # publishable
├── database/migrations/
│   ├── 2026_01_01_000000_create_binotel_calls_table.php
│   └── 2026_01_01_000001_create_binotel_customers_table.php
├── routes/
│   └── webhooks.php                # auto-loaded ServiceProvider'ом
├── resources/js/
│   └── binotel-ws-client.js        # ES module helper для бровзерного WS
├── src/
│   ├── BinotelServiceProvider.php
│   ├── BinotelManager.php          # Facade root (Binotel::calls(), ::stats(), ::customers(), ::settings())
│   ├── Facades/Binotel.php
│   ├── Contracts/
│   │   ├── BinotelClient.php
│   │   └── WebhookValidator.php
│   ├── Http/
│   │   ├── BinotelHttpClient.php   # на базі Illuminate\Http\Client\Factory
│   │   ├── Controllers/
│   │   │   ├── CallSettingsController.php
│   │   │   └── CallCompletedController.php
│   │   └── Middleware/
│   │       └── VerifyBinotelSource.php   # IP-whitelist + content-type
│   ├── Services/
│   │   ├── CallService.php         # calls/*
│   │   ├── StatsService.php        # stats/*
│   │   ├── CustomerService.php     # customers/*
│   │   └── SettingsService.php     # settings/*
│   ├── Data/                       # readonly DTO, PHP 8.4
│   │   ├── CallDetails.php
│   │   ├── HistoryEntry.php
│   │   ├── Customer.php
│   │   ├── Employee.php
│   │   ├── PbxRoute.php
│   │   ├── VoiceFile.php
│   │   ├── CallRecord.php
│   │   ├── Webhook/
│   │   │   ├── CallSettingsPayload.php
│   │   │   ├── CallCompletedPayload.php
│   │   │   └── CallSettingsResponse.php   # builder для customerData/routeData/variables
│   │   └── Enums/
│   │       ├── CallType.php        # Incoming = 0, Outgoing = 1
│   │       ├── PresenceState.php   # active|work in crm|break in work|inactive
│   │       └── Disposition.php
│   ├── Events/
│   │   ├── IncomingCall.php        # dispatched з api-call-settings
│   │   ├── CallCompleted.php       # dispatched з api-call-completed
│   │   └── OutboundCallInitiated.php
│   ├── Models/                     # лише при config('binotel.persistence.enabled')
│   │   ├── BinotelCall.php
│   │   └── BinotelCustomer.php
│   ├── Listeners/
│   │   └── PersistCompletedCall.php  # опціональний, реєструється коли persistence увімкнено
│   ├── Console/
│   │   └── InstallCommand.php      # binotel:install (publish config/migrations)
│   └── Exceptions/
│       ├── BinotelException.php
│       ├── ApiException.php        # status !== 'success'
│       ├── AuthenticationException.php
│       ├── RateLimitException.php
│       └── InvalidWebhookException.php
└── tests/
    ├── TestCase.php                # Orchestra Testbench
    ├── Unit/
    │   ├── Data/CallDetailsTest.php
    │   ├── Services/CallServiceTest.php
    │   └── Webhook/CallSettingsResponseTest.php
    └── Feature/
        ├── Http/CallCompletedControllerTest.php
        ├── Http/CallSettingsControllerTest.php
        ├── Http/VerifyBinotelSourceTest.php
        └── EventDispatchTest.php
```

---

## Ключові архітектурні рішення

### 1. HTTP-клієнт (`BinotelHttpClient`)

Замість «голого» cURL із семплу — обгортка над `Illuminate\Http\Client\Factory`:
- автоматично додає `key`/`secret` у JSON-body;
- `->timeout()`, `->retry(3, 200, throw: false)` зі списку retry'абельних статусів;
- мапить `status !== 'success'` у typed exceptions (`ApiException`, `AuthenticationException`);
- логування у канал `config('binotel.logging.channel')`;
- macroable, щоб у тестах підмінити через `Http::fake()`;
- метод `post(string $endpoint, array $params): array` (endpoint без `.json` і без base URL).

### 2. Сервіси-фасади

Кожен сервіс — тонкий wrapper над клієнтом, який повертає **типізовані DTO**:

```php
final class CallService
{
    public function __construct(private readonly BinotelHttpClient $http) {}

    public function internalToExternal(string $internalNumber, string $externalNumber): string
    {
        $response = $this->http->post('calls/internal-number-to-external-number', [
            'internalNumber' => $internalNumber,
            'externalNumber' => $externalNumber,
        ]);

        OutboundCallInitiated::dispatch($response['generalCallID'], $internalNumber, $externalNumber);

        return (string) $response['generalCallID'];
    }
    // ... external-to-external, attended-transfer, hangup, with-announcement, with-ivr
}
```

Аналогічно: `StatsService` (15 методів), `CustomerService` (8 методів), `SettingsService` (4 методи) — повне покриття списку endpoint'ів з `doc.html`.

### 3. DTO на PHP 8.4

Усі payload'и Binotel мапляться у readonly-класи з factory-методом `fromArray`:

```php
final readonly class CallDetails
{
    public function __construct(
        public string $callId,
        public string $generalCallId,
        public CallType $type,
        public \DateTimeImmutable $startTime,
        public string $externalNumber,
        public ?string $internalNumber,
        public Disposition $disposition,
        /** @var list<HistoryEntry> */
        public array $history,
    ) {}

    public static function fromArray(array $data): self { /* ... */ }
}
```

PHP 8.4-фічі:
- **Property hooks** для lazy-derived полів (наприклад, `duration` з `history`);
- **Asymmetric visibility** там, де DTO мутується через builder (`CallSettingsResponse`);
- **`array_find`/`array_any`** замість `array_filter(...)[0] ?? null`;
- `#[\Override]` на всіх перевизначеннях.

### 4. Webhook-обробка

`BinotelServiceProvider` реєструє два POST-роути з префіксом з конфігу (за замовч. `binotel/webhooks`):

```php
// routes/webhooks.php
Route::post('call-settings', CallSettingsController::class)->name('binotel.call-settings');
Route::post('call-completed', CallCompletedController::class)->name('binotel.call-completed');
```

Обидва мають middleware `VerifyBinotelSource`:
- whitelisted IPs з `doc.html` зашиті у клас + override через `config('binotel.webhooks.allowed_ips')`;
- враховує `TrustProxies` (Laravel 12+ uses `bootstrap/app.php` middleware groups);
- 403 при невалідному IP, лог через configured channel.

**`CallCompletedController`**:
- парсить payload у `CallCompletedPayload` DTO;
- `CallCompleted::dispatch($payload)` (юзер пише listener'и);
- повертає `{"status":"success"}` 200 щоб уникнути 7 ретраїв.

**`CallSettingsController`** (синхронний — Binotel чекає response):
- парсить у `CallSettingsPayload`;
- `IncomingCall::dispatch($payload)` — listener'и **синхронні** (повинні встигнути за timeout Binotel);
- listener може мутувати DTO `CallSettingsResponse`;
- controller серіалізує `CallSettingsResponse` в один з форматів: `customerData` / `routeData` / `variables`.

```php
class HandleIncomingCall
{
    public function handle(IncomingCall $event): void
    {
        $customer = Customer::firstWhere('phone', $event->payload->externalNumber);
        if ($customer) {
            $event->respondWith(CallSettingsResponse::customer(
                name: $customer->name,
                description: "Договір #{$customer->contract_id}",
                linkToCrmUrl: route('crm.customer', $customer),
                linkToCrmTitle: 'Відкрити в CRM',
            ));
        }
    }
}
```

### 5. WebSocket: бровзерний клієнт

`resources/js/binotel-ws-client.js` — мінімальний ES-модуль:

```js
export function connectBinotel({ key, secret, onEvent, onError }) {
    const ws = new WebSocket('wss://ws.binotel.com:9002');
    ws.onmessage = (e) => {
        if (e.data.includes('Please, authorise!')) {
            ws.send(JSON.stringify({ task: 'authLikeService', key, secret }));
        } else {
            try { onEvent(JSON.parse(e.data)); } catch { onEvent({ raw: e.data }); }
        }
    };
    ws.onerror = onError;
    return ws;
}
```

PHP-сторона видає короткоживучий signed-token endpoint (`GET /binotel/ws-credentials`) → щоб не світити `secret` у HTML фронтенду в plaintext.

### 6. Опціональна персистенція

```php
'persistence' => [
    'enabled' => env('BINOTEL_PERSIST', false),
    'connection' => env('BINOTEL_DB_CONNECTION'),
    'table_calls' => 'binotel_calls',
    'table_customers' => 'binotel_customers',
],
```

Коли `enabled=true`:
- `BinotelServiceProvider` реєструє listener `PersistCompletedCall` на `CallCompleted`;
- юзер запускає `php artisan vendor:publish --tag=binotel-migrations` → `php artisan migrate`.

### 7. Конфіг

```php
// config/binotel.php
return [
    'credentials' => [
        'key' => env('BINOTEL_KEY'),
        'secret' => env('BINOTEL_SECRET'),
    ],
    'http' => [
        'base_url' => env('BINOTEL_BASE_URL', 'https://api.binotel.com/api/4.0/'),
        'timeout' => 10,
        'retry' => ['times' => 3, 'sleep_ms' => 200],
    ],
    'webhooks' => [
        'route_prefix' => 'binotel/webhooks',
        'middleware' => ['api'],
        'verify_ip' => true,
        'allowed_ips' => null, // null = вшита whitelist з doc.html
    ],
    'websocket' => [
        'url' => 'wss://ws.binotel.com:9002',
    ],
    'persistence' => [/* див. вище */],
    'logging' => ['channel' => env('BINOTEL_LOG_CHANNEL', 'stack')],
];
```

### 8. Public API (DX)

```php
use Binotel\Laravel\Facades\Binotel;

// вихідний дзвінок з Laravel-сайту:
$callId = Binotel::calls()->internalToExternal('910', '0443334023');

// статистика:
$details = Binotel::stats()->callDetails(['2255713']);
$record  = Binotel::stats()->callRecord('12501059');

// CRM:
$customer = Binotel::customers()->create(new Customer(
    name: 'Новий клієнт',
    numbers: ['0970003322'],
    email: 'x@example.com',
));

// співробітники / роутинг:
$employees = Binotel::settings()->employees();
Binotel::settings()->setPresence($employee, PresenceState::Active);
```

### 9. Composer & метадані

```json
{
    "name": "binotel/laravel-binotel",
    "type": "library",
    "require": {
        "php": "^8.4",
        "illuminate/contracts": "^12.0|^13.0",
        "illuminate/http": "^12.0|^13.0",
        "illuminate/support": "^12.0|^13.0"
    },
    "require-dev": {
        "phpunit/phpunit": "^11.0",
        "orchestra/testbench": "^10.0|^11.0",
        "larastan/larastan": "^3.0",
        "laravel/pint": "^1.18"
    },
    "extra": {
        "laravel": {
            "providers": ["Binotel\\Laravel\\BinotelServiceProvider"],
            "aliases": { "Binotel": "Binotel\\Laravel\\Facades\\Binotel" }
        }
    }
}
```

---

## Етапи реалізації

1. **Bootstrap пакета** — `composer.json`, `BinotelServiceProvider`, `config/binotel.php`, базовий Testbench-`TestCase`, GH Actions matrix-workflow.
2. **HTTP-клієнт** — `BinotelHttpClient` з `Http::macro`/`Factory`, exception-mapping, тести через `Http::fake()`.
3. **DTO + Enums** — усі моделі з `fromArray`, unit-тести парсингу на фікстурах з `samples-*.php`.
4. **CallService** — повне покриття 7 endpoint'ів `calls/*`, фічурні тести.
5. **StatsService** — 15 методів `stats/*`, окрема обережність для `call-record`.
6. **CustomerService** + **SettingsService** — решта endpoint'ів.
7. **Webhook-частина**:
   - `VerifyBinotelSource` middleware + IP whitelist;
   - `CallCompletedController` + `CallCompleted` event + 200 response;
   - `CallSettingsController` + `IncomingCall` event + `CallSettingsResponse` builder.
8. **Опціональна персистенція** — міграції, моделі, listener `PersistCompletedCall`.
9. **WebSocket-helper** — JS-модуль `binotel-ws-client.js`, опціональний credentials-endpoint.
10. **Console** — `binotel:install` команда (publish config + migrations + JS-asset).
11. **Документація** — README з повним cookbook'ом.
12. **Static analysis & polish** — Larastan level 8, Pint, фінальний CHANGELOG.

---

## Критичні файли-референси

- `doc-tmp/doc.html` — повний список endpoint'ів, формати відповідей, IP-whitelist, ретрай-розклад.
- `doc-tmp/binotel-api-4.0.0-samples/API-REST/BinotelApi.php` — еталонний cURL-клієнт.
- `samples-api-rest-{calls,stats,customers,settings}.php` — фікстури для unit-тестів DTO.
- `API-CALL-COMPLETED/samples-api-call-completed.php` — формат webhook-payload.
- `API-CALL-SETTINGS/samples-api-call-settings.php` + `search-client-in-mysql.php` — три форми response та IP-список.
- `WebSocket/index.html` — auth-handshake.

---

## Верифікація

1. **CI-matrix** проходить на PHP 8.4 × Laravel 12 і 13: `composer test`, `composer analyse`, `composer pint --test`.
2. **Unit-тести**: усі DTO коректно парсять фікстури з офіційних семплів.
3. **Feature-тести з `Http::fake()`**: кожен публічний метод сервісів робить рівно один запит з очікуваним payload.
4. **Webhook-тести**:
   - `VerifyBinotelSource`: 403 для не-whitelisted IP, 200 для whitelisted.
   - `CallCompletedController`: відправляє event, повертає `{"status":"success"}` 200.
   - `CallSettingsController`: для кожної з трьох форм response — правильний JSON-output.
5. **Persistence-тести**: при `enabled=true` listener зберігає рядок у `binotel_calls`.
6. **Manual smoke** (опційно) із test-credentials Binotel.
7. **Static analysis**: Larastan level 8 — 0 помилок; Pint — 0 diff.
