# laravel-binotel

Laravel-пакет для роботи з [Binotel API 4.0](http://developers.binotel.ua/): вихідні дзвінки з сайту, прийом вхідних дзвінків через webhook'и, статистика, CRM-операції і real-time WebSocket-події.

- **PHP** 8.4+
- **Laravel** 12 / 13
- **Тести** PHPUnit 11 + Orchestra Testbench

## Можливості

| Можливість | Опис |
|-----------|------|
| `Binotel::calls()` | 7 endpoint'ів `calls/*` — internal→external, external→external, transfer, hangup, with-announcement, with-IVR. |
| `Binotel::stats()` | 15 endpoint'ів `stats/*` — incoming/outgoing for period, online-calls, history, call-details, call-record. |
| `Binotel::customers()` | 8 endpoint'ів `customers/*` — list, take-by-id, take-by-label, search, create, update, delete, listOfLabels. |
| `Binotel::settings()` | 4 endpoint'и `settings/*` — list-of-employees, list-of-routes, list-of-voice-files, change-presence. |
| **Уніфікований webhook** | `POST /binotel/webhooks` маршрутизує всі типи Binotel-подій по `requestType`. |
| **Webhook'и життєвого циклу** | Реал-тайм події: `CallReceived` (RINGING), `CallAnswered`, `CallHungUp`, `CallTransferred`. |
| Webhook `apiCallCompleted` | `CallCompleted` event + автоматичне `{"status":"success"}` (запобігає 7 ретраям Binotel). |
| Webhook `apiCallSettings` | Синхронний `IncomingCall` event + builder для трьох форм response (`customerData` / `routeData` / `variables`). |
| **Cache helper** | `Binotel::settings()->cached(3600)->employees()` — кеш рідкозмінних даних. |
| **Phone normalization** | `PhoneNumber::normalize($n)` → E.164 без зовнішніх залежностей. |
| **Eloquent traits** | `HasBinotelCalls`, `CausesBinotelCalls`, `ReceivesBinotelCalls` — миттєва прив'язка дзвінків до моделей. |
| IP-whitelist middleware | Перевірка REMOTE_ADDR проти whitelist Binotel-серверів. |
| Опціональна персистенція | Eloquent-моделі + 2 таблиці (`binotel_calls`, `binotel_call_history`) + автоматичний resolve `customer_id`/`employee_id`/`pbx_id`. |
| WebSocket | ESM JS-клієнт для бровзера + опціональний короткоживучий credentials endpoint. |

## Встановлення

```bash
composer require binotel/laravel-binotel
php artisan binotel:install
```

`binotel:install` опублікує `config/binotel.php`. За потреби також:

```bash
php artisan binotel:install --migrations --js --assets
```

`--assets` копіює дефолтний звук вхідного дзвінка в `public/vendor/binotel/binotel-ring.mp3` (використовується JS-віджетом; сигнал опційний).

Додайте у `.env`:

```env
BINOTEL_KEY=your-api-key
BINOTEL_SECRET=your-api-secret

# (опційно) увімкнути збереження дзвінків у БД
BINOTEL_PERSIST=true
```

> Отримати credentials: написати на support@binotel.ua з темою «Получение авторизационных данных для REST API».

## Швидкий старт

### Вихідний дзвінок

```php
use Binotel\Laravel\Facades\Binotel;

$generalCallId = Binotel::calls()->internalToExternal('910', '0443334023');
```

Очікувано спрацьовує подія `Binotel\Laravel\Events\OutboundCallInitiated`.

### Прийом вхідного дзвінка (api-call-settings)

1. У кабінеті Binotel налаштуйте URL `https://your.app/binotel/webhooks/call-settings`.
2. Зареєструйте listener:

```php
// app/Providers/EventServiceProvider.php
use Binotel\Laravel\Events\IncomingCall;

protected $listen = [
    IncomingCall::class => [
        \App\Listeners\BinotelHandleIncomingCall::class,
    ],
];
```

```php
// app/Listeners/BinotelHandleIncomingCall.php
use App\Models\Customer;
use Binotel\Laravel\Data\Webhook\CallSettingsResponse;
use Binotel\Laravel\Events\IncomingCall;

final class BinotelHandleIncomingCall
{
    public function handle(IncomingCall $event): void
    {
        $customer = Customer::firstWhere('phone', $event->payload->externalNumber);

        if ($customer) {
            $event->respondWith(CallSettingsResponse::customer(
                name: $customer->name,
                description: "Договір #{$customer->contract_id}",
                assignedToEmployeeEmail: $customer->manager?->email,
                linkToCrmUrl: route('crm.customer', $customer),
                linkToCrmTitle: 'Відкрити в CRM',
            ));
        }
    }
}
```

> Listener'и **синхронні** — Binotel чекає на response. Не виконуйте довгу роботу.

### Webhook'и життєвого циклу (real-time)

Окрім `apiCallSettings`/`apiCallCompleted`, Binotel шле 4 webhook'и в режимі реального часу.
**Це знімає потребу у браузерному WebSocket для більшості сценаріїв адмінки.**

```php
use Binotel\Laravel\Events\{CallReceived, CallAnswered, CallHungUp, CallTransferred};

// app/Providers/EventServiceProvider.php
protected $listen = [
    CallReceived::class    => [\App\Listeners\NotifyAdminAboutIncomingCall::class],
    CallAnswered::class    => [\App\Listeners\StartCallTimer::class],
    CallHungUp::class      => [\App\Listeners\StopCallTimer::class],
    CallTransferred::class => [\App\Listeners\LogTransfer::class],
];
```

```php
final class NotifyAdminAboutIncomingCall implements ShouldQueue
{
    public function handle(CallReceived $event): void
    {
        broadcast(new IncomingCallBroadcast(
            phone: $event->payload->externalNumber,
            internalNumber: $event->payload->internalNumber,
            generalCallId: $event->payload->generalCallId,
        ));
    }
}
```

Усі 6 webhook-типів (`apiCallSettings`, `apiCallCompleted`, `receivedTheCall`, `answeredTheCall`,
`hangupTheCall`, `transferredTheCall`) налаштовуються на **одну і ту саму URL** у кабінеті
Binotel — пакет сам диспатчить події по `requestType`.

### Завершення дзвінка (api-call-completed)

```php
// app/Providers/EventServiceProvider.php
protected $listen = [
    \Binotel\Laravel\Events\CallCompleted::class => [
        \App\Listeners\StoreBinotelCall::class,
    ],
];
```

```php
use Binotel\Laravel\Events\CallCompleted;

final class StoreBinotelCall implements ShouldQueue
{
    public function handle(CallCompleted $event): void
    {
        $details = $event->payload->callDetails;
        // ... ваша логіка (CRM, нотифікації, аналітика)
    }
}
```

Controller завжди повертає `{"status":"success"}` — Binotel не ретраїть.

### Маршрутизація на інший сценарій

```php
$event->respondWith(
    CallSettingsResponse::route('3810') // ID сценарію Binotel
);
```

### IVR-змінні

```php
$event->respondWith(
    CallSettingsResponse::withVariables(['orderId' => (string) $order->id])
);
```

### Статистика

```php
use Carbon\Carbon;

$today = Binotel::stats()->listOfCallsForPeriod(
    Carbon::today(),
    Carbon::today()->endOfDay(),
);

$details = Binotel::stats()->callDetails(['2255713', '2256039']);
$record  = Binotel::stats()->callRecord('12501059'); // CallRecord::$url → MP3
```

### CRM

```php
use Binotel\Laravel\Data\Customer;

$id = Binotel::customers()->create(new Customer(
    id: null,
    name: 'Новий клієнт',
    numbers: ['0970003322'],
    email: 'x@example.com',
));

$found = Binotel::customers()->search('Іван');
```

### Управління співробітниками

```php
use Binotel\Laravel\Data\Enums\PresenceState;

$employees = Binotel::settings()->employees();
Binotel::settings()->setPresence('58', PresenceState::Active);
```

### Дзвінок між двома зовнішніми номерами (без internal extension)

`phoneNumber` — обов'язковий caller-id, має бути одним з ваших PBX-номерів
(розділ "Линии" у кабінеті Binotel). Без нього Binotel повертає `code: 103`.

```php
Binotel::calls()->externalToExternal(
    externalNumber1: '380XXXXXXXXX',  // ваш менеджер / мобільний
    externalNumber2: '380965160180',  // клієнт
    phoneNumber: '380XXXXXXXXX',      // PBX-номер як caller-id
    limitCallTime: 120,               // опційно, у секундах
);
```

## WebSocket (real-time)

Binotel WebSocket-ендпоінт `wss://ws.binotel.com:9002` стрімить події дзвінків (ringing, answered, etc.). Цей пакет надає **бровзерний JS-клієнт**.

```bash
php artisan binotel:install --js
# → public/resources/js/vendor/binotel/binotel-ws-client.js
```

```html
<script type="module">
import { connectBinotel } from '/resources/js/vendor/binotel/binotel-ws-client.js';

const conn = connectBinotel({
    key: '{{ config("binotel.credentials.key") }}',     // або з тимчасового endpoint
    secret: '{{ config("binotel.credentials.secret") }}',
    onEvent: (event) => console.log('Binotel event:', event),
    onOpen: (authorised) => console.log('connected, auth:', authorised),
});
</script>
```

> ⚠️ `secret` стає видимим у HTML. Якщо це неприйнятно — увімкніть короткоживучий endpoint:
> ```php
> // config/binotel.php
> 'websocket' => [
>     'expose_credentials' => true,
>     'credentials_middleware' => ['web', 'auth'],
> ],
> ```

## Кешування рідкозмінних даних

Список співробітників, маршрутів і voice-файлів змінюється рідко — не варто
запитувати API кожного разу:

```php
use Binotel\Laravel\Facades\Binotel;

$employees = Binotel::settings()->cached(3600)->employees();   // 1 година
$voices    = Binotel::settings()->cached()->voiceFiles();      // forever (до Cache::flush())

// без cached() — звичайний uncached запит:
$realtime = Binotel::stats()->onlineCalls();
```

Cache key детермінований від endpoint'а та параметрів (`md5(...)`),
зберігається у дефолтному `cache.default` сторі. Інвалідація — `Cache::flush()` або
прицільно по ключу.

## Прив'язка дзвінків до ваших моделей

Замість фільтрації за номером — додайте трейти у власні моделі.

```php
// app/Models/Customer.php
use Binotel\Laravel\Concerns\HasBinotelCalls;

class Customer extends Model
{
    use HasBinotelCalls;
}

// app/Models/User.php  (співробітник, який робить дзвінки)
use Binotel\Laravel\Concerns\CausesBinotelCalls;

class User extends Authenticatable
{
    use CausesBinotelCalls;
}
```

```env
BINOTEL_CUSTOMER_CLASS=App\Models\Customer
BINOTEL_EMPLOYEE_CLASS=App\Models\User
```

```php
// resolve.* колонки у config/binotel.php — за замовчуванням:
//   customer_phone_column   = 'phone'                      (E.164 формат)
//   employee_internal_column = 'binotel_internal_number'

$customer->binotelCalls;            // всі дзвінки клієнта
$customer->lastBinotelCall();
$customer->missedBinotelCalls;

$user->binotelCallsToday;            // дзвінки співробітника за сьогодні
$user->binotelCallsBetween($from, $to);
```

`PersistCompletedCall` listener при `BINOTEL_PERSIST=true` автоматично знаходить
`Customer` за телефоном (з нормалізацією E.164) і `User` за internal-номером,
пише `customer_id`/`employee_id` у `binotel_calls`.

## Опціональне логування дзвінків

```env
BINOTEL_PERSIST=true
```

```bash
php artisan vendor:publish --tag=binotel-migrations
php artisan migrate
```

Listener `PersistCompletedCall` тепер автоматично прослуховує `CallCompleted` і робить `updateOrCreate` у `binotel_calls`. Доступна модель `Binotel\Laravel\Models\BinotelCall`.

## Тестування у вашому додатку

`BinotelHttpClient` інтегрується з `Illuminate\Http\Client\Factory`, тому в тестах можна:

```php
use Illuminate\Support\Facades\Http;

Http::fake([
    'api.binotel.com/*' => Http::response(['status' => 'success', 'generalCallID' => '1']),
]);

$id = Binotel::calls()->internalToExternal('910', '0443334023');
```

## Конфігурація

Усі ключі див. у `config/binotel.php` після `php artisan binotel:install`.

| Env | Default | Опис |
|-----|---------|------|
| `BINOTEL_KEY` | — | API ключ |
| `BINOTEL_SECRET` | — | API секрет |
| `BINOTEL_BASE_URL` | `https://api.binotel.com/api/4.0/` | base URL REST API |
| `BINOTEL_HTTP_TIMEOUT` | `10` | timeout у секундах |
| `BINOTEL_HTTP_RETRY_TIMES` | `3` | кількість ретраїв |
| `BINOTEL_HTTP_RETRY_SLEEP` | `200` | пауза між ретраями (мс) |
| `BINOTEL_WEBHOOKS_ENABLED` | `true` | реєструвати webhook-роути |
| `BINOTEL_WEBHOOK_PREFIX` | `binotel/webhooks` | префікс webhook-роутів |
| `BINOTEL_VERIFY_IP` | `true` | перевіряти REMOTE_ADDR проти whitelist |
| `BINOTEL_PERSIST` | `false` | автоматично зберігати дзвінки в БД |
| `BINOTEL_DB_CONNECTION` | — | окреме database connection для Binotel-таблиць |
| `BINOTEL_LOG_CHANNEL` | `stack` | log-канал |

## Безпека

- За замовчуванням webhook-роути захищені IP-whitelist'ом 26 серверів Binotel (адреси у `VerifyBinotelSource::DEFAULT_ALLOWED_IPS`). Override через `config('binotel.webhooks.allowed_ips')`.
- Якщо ваш Laravel за reverse-proxy — налаштуйте `TrustedProxies` у `bootstrap/app.php`, інакше Binotel IP не співпаде.
- WebSocket `secret` — окремі credentials, скомпрометований не дає доступу до REST API лише за умови, що Binotel розрізняє scope (перевірте з підтримкою).

## Розробка

```bash
composer test
composer analyse   # phpstan
composer lint      # pint --test
composer format    # pint
```

CI: matrix PHP 8.4 × Laravel 12.* / 13.* (`.github/workflows/tests.yml`).

## Ліцензія

MIT — див. `LICENSE.md`.
