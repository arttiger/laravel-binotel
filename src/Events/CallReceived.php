<?php

declare(strict_types=1);

namespace Binotel\Laravel\Events;

use Binotel\Laravel\Data\Webhook\CallReceivedPayload;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Дзвінок щойно поступив на PBX (RINGING).
 *
 * Disposition: ще немає. Listener'и можуть слугувати real-time-нотифікаціями
 * для адмінки замість браузерного WebSocket.
 */
final class CallReceived
{
    use Dispatchable;

    public function __construct(public readonly CallReceivedPayload $payload) {}
}
