<?php

declare(strict_types=1);

namespace Binotel\Laravel\Http\Controllers;

use Binotel\Laravel\Data\Webhook\CallCompletedPayload;
use Binotel\Laravel\Events\CallCompleted;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Обробляє api-call-completed webhook.
 *
 * Binotel робить до 7 ретраїв (immediately, +20m, +40m, +60m, +4h, +8h, +24h),
 * якщо не отримує `{"status":"success"}` 200 — тому повертаємо це завжди,
 * навіть якщо listener'и викинули помилку (інакше отримаємо 7 повторів за 38 годин).
 */
final class CallCompletedController
{
    public function __invoke(Request $request): JsonResponse
    {
        // Binotel шле application/x-www-form-urlencoded.
        // $request->all() обʼєднує query та body.
        $payload = CallCompletedPayload::fromArray($request->all());

        CallCompleted::dispatch($payload);

        return new JsonResponse(['status' => 'success']);
    }
}
