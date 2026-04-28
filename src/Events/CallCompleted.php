<?php

declare(strict_types=1);

namespace Binotel\Laravel\Events;

use Binotel\Laravel\Data\Webhook\CallCompletedPayload;
use Illuminate\Foundation\Events\Dispatchable;

final class CallCompleted
{
    use Dispatchable;

    public function __construct(
        public readonly CallCompletedPayload $payload,
    ) {}
}
