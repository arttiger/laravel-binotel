<?php

declare(strict_types=1);

namespace Binotel\Laravel\Events;

use Binotel\Laravel\Data\Webhook\CallAnsweredPayload;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Слухавку взяли — почалась реальна розмова.
 */
final class CallAnswered
{
    use Dispatchable;

    public function __construct(public readonly CallAnsweredPayload $payload) {}
}
