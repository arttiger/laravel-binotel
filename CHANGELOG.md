# Changelog

## [0.1.0] — Unreleased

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
