<?php

declare(strict_types=1);

namespace Binotel\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class OutboundCallInitiated
{
    use Dispatchable;

    public function __construct(
        public readonly string $generalCallId,
        public readonly string $endpoint,
        /** @var array<string,mixed> */
        public readonly array $params,
    ) {}
}
