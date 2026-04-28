<?php

declare(strict_types=1);

namespace Binotel\Laravel\Events;

use Binotel\Laravel\Data\Webhook\CallSettingsPayload;
use Binotel\Laravel\Data\Webhook\CallSettingsResponse;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Подія, що диспатчиться при отриманні api-call-settings webhook.
 *
 * Listener'и СИНХРОННІ — Binotel чекає на response. Listener формує відповідь
 * через $event->respondWith(...), або через прямий доступ до $event->response.
 *
 * Використовується asymmetric visibility (PHP 8.4): public(get) protected(set).
 */
final class IncomingCall
{
    use Dispatchable;

    public protected(set) CallSettingsResponse $response;

    public function __construct(
        public readonly CallSettingsPayload $payload,
    ) {
        $this->response = new CallSettingsResponse();
    }

    public function respondWith(CallSettingsResponse $response): void
    {
        $this->response = $response;
    }
}
