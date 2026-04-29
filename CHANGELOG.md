# Changelog

## [0.2.0] — 2026-04-29

### Added (Phase 1: Webhook lifecycle events)

- Унифікований endpoint `POST /binotel/webhooks` (`Binotel\Laravel\Http\Controllers\WebhookController`), який маршрутизує по полю `requestType`.
- 4 нові події життєвого циклу дзвінка (Binotel шле їх real-time, без ретраїв):
  - `Binotel\Laravel\Events\CallReceived` — `requestType=receivedTheCall` (RINGING)
  - `Binotel\Laravel\Events\CallAnswered` — `requestType=answeredTheCall`
  - `Binotel\Laravel\Events\CallHungUp`   — `requestType=hangupTheCall`
  - `Binotel\Laravel\Events\CallTransferred` — `requestType=transferredTheCall`
- Відповідні DTO: `CallReceivedPayload`, `CallAnsweredPayload`, `CallHungUpPayload`, `CallTransferredPayload`.
- Повний `Disposition` enum згідно з офіційною таблицею `doc.html#disposition`: ANSWER, TRANSFER, ONLINE, BUSY, NOANSWER, CANCEL, CONGESTION, CHANUNAVAIL, VM, VM-SUCCESS, SMS-SENDING, SMS-SUCCESS, SMS-FAILED, SUCCESS, FAILED + порожнє значення + `Other` як fallback. Методи `isAnswered()`, `isMissed()`.
- Legacy роути `/call-settings` та `/call-completed` зберігаються для backwards compat.

### Added (Phase 2: DX & каш-шар)

- Абстрактний `Binotel\Laravel\Services\BinotelService` з методом `cached(?int $seconds = 3600)` — повертає новий екземпляр сервісу з кешем для наступних запитів.
- `Binotel\Laravel\Support\PhoneNumber` — нормалізація номерів до E.164 без зовнішніх залежностей (UA-default), методи `normalize()`, `isValid()`, `equals()`.
- Eloquent-трейти у `Binotel\Laravel\Concerns`:
  - `HasBinotelCalls` — для моделі клієнта (Customer/Contact/Lead).
  - `CausesBinotelCalls` — для моделі співробітника (User/Employee).
  - `ReceivesBinotelCalls` — для моделі PBX-лінії.
- Конфіг `binotel.persistence.{customer_class, employee_class, pbx_class}` + `resolve.*_column` для автоматичної прив'язки рядків `binotel_calls` до сутностей вашого проєкту.

### Added (Phase 3: Persistence)

- Окрема таблиця `binotel_call_history` + модель `BinotelCallHistory` з cascade-зв'язком до `binotel_calls`.
- `PersistCompletedCall` listener тепер:
  - резолвить `customer_id`/`employee_id`/`pbx_id` через відповідні моделі;
  - нормалізує телефонний номер до E.164 перед записом;
  - синхронізує records у `binotel_call_history` з `historyData`.
- Колонки `customer_id`, `employee_id`, `pbx_id`, `is_new_call` додано у `binotel_calls`.

## [0.1.1] — 2026-04-28

### Fixed (BREAKING — звірено з doc.html)

- `CallService::externalToExternal` — параметр перейменовано `phoneNumber` → `pbxNumber` (Binotel API вимагає саме цю назву; з `phoneNumber` повертає `code: 103 Not enough data`). Параметр обов'язковий. Додано `playbackWaiting`.
- `CallService::externalToIncomingCall` — повністю змінена сигнатура: тепер `(externalNumber, pbxNumber, pbxNumberInExternalCall?)`. Стара сигнатура з `generalCallID` була неправильною (не відповідала API).
- `CallService::internalToExternal` — додані опціональні параметри `pbxNumber`, `limitCallTime`, `callTimeToExt`.
- `CallService::callWithIvr` — додано опціональний `rewriteInternalNumber`.

## [0.1.0] — 2026-04-27

Initial release.

### Added

- `BinotelManager` фасад з 4 сервісами: `calls()`, `stats()`, `customers()`, `settings()`.
- `BinotelHttpClient` поверх `Illuminate\Http\Client\Factory` — підтримка `Http::fake()` у тестах.
- `CallService` — 7 endpoint'ів `calls/*`.
- `StatsService` — 15 endpoint'ів `stats/*` (включно з `call-details` та `call-record`).
- `CustomerService` — 8 endpoint'ів `customers/*`.
- `SettingsService` — 4 endpoint'и `settings/*`.
- Webhook routes:
  - `POST /binotel/webhooks/call-completed` → подія `CallCompleted`, автовідповідь `{"status":"success"}`.
  - `POST /binotel/webhooks/call-settings` → подія `IncomingCall` із синхронним listener'ом, builder `CallSettingsResponse` для трьох форм відповіді.
- Middleware `VerifyBinotelSource` з вшитою whitelist'ою IP-адрес Binotel.
- Readonly DTO на PHP 8.4: `CallDetails`, `HistoryEntry`, `Customer`, `Employee`, `PbxRoute`, `VoiceFile`, `CallRecord`, `Label` + enums (`CallType`, `Disposition`, `PresenceState`).
- Опціональна персистенція: міграції `binotel_calls`/`binotel_customers`, моделі `BinotelCall`/`BinotelCustomer`, listener `PersistCompletedCall`.
- WebSocket клієнт-helper (`resources/js/binotel-ws-client.js`).
- `binotel:install` artisan-команда.
- CI: matrix PHP 8.4 × Laravel 12.*/13.*.
