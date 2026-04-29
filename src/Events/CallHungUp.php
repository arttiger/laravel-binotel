<?php

declare(strict_types=1);

namespace Binotel\Laravel\Events;

use Binotel\Laravel\Data\Webhook\CallHungUpPayload;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Дзвінок завершено (швидкий webhook — без чекання повної аналітики apiCallCompleted).
 */
final class CallHungUp
{
    use Dispatchable;

    public function __construct(public readonly CallHungUpPayload $payload) {}
}
