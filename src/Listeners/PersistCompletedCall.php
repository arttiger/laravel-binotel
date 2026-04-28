<?php

declare(strict_types=1);

namespace Binotel\Laravel\Listeners;

use Binotel\Laravel\Events\CallCompleted;
use Binotel\Laravel\Models\BinotelCall;

final class PersistCompletedCall
{
    public function handle(CallCompleted $event): void
    {
        $details = $event->payload->callDetails;
        $generalCallId = $details->generalCallId;

        if ($generalCallId === '') {
            return;
        }

        BinotelCall::query()->updateOrCreate(
            ['general_call_id' => $generalCallId],
            [
                'call_id'         => $details->callId,
                'call_type'       => $details->type->value,
                'start_time'      => $details->startTime,
                'external_number' => $details->externalNumber,
                'internal_number' => $details->internalNumber,
                'disposition'     => $details->disposition->value,
                'waitsec'         => $details->waitsec,
                'billsec'         => $details->billsec,
                'payload'         => $event->payload->raw,
            ],
        );
    }
}
