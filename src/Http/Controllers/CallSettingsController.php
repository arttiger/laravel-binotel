<?php

declare(strict_types=1);

namespace Binotel\Laravel\Http\Controllers;

use Binotel\Laravel\Data\Webhook\CallSettingsPayload;
use Binotel\Laravel\Events\IncomingCall;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Обробляє api-call-settings webhook (синхронний — Binotel чекає response).
 *
 * Ми диспатчимо IncomingCall event і даємо listener'ам заповнити $event->response.
 * Якщо жоден listener не задав response — повертаємо порожній JSON {} як no-op.
 */
final class CallSettingsController
{
    public function __construct(private readonly Dispatcher $events) {}

    public function __invoke(Request $request): JsonResponse
    {
        $payload = CallSettingsPayload::fromArray($request->all());

        $event = new IncomingCall($payload);
        $this->events->dispatch($event);

        $body = $event->response->isEmpty() ? new \stdClass() : $event->response->toArray();

        return new JsonResponse($body);
    }
}
