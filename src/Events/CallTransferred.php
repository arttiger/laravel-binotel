<?php

declare(strict_types=1);

namespace Binotel\Laravel\Events;

use Binotel\Laravel\Data\Webhook\CallTransferredPayload;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Дзвінок було переведено з одного співробітника на іншого.
 */
final class CallTransferred
{
    use Dispatchable;

    public function __construct(public readonly CallTransferredPayload $payload) {}
}
