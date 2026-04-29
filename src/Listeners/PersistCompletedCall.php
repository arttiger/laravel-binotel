<?php

declare(strict_types=1);

namespace Binotel\Laravel\Listeners;

use Binotel\Laravel\Data\CallDetails;
use Binotel\Laravel\Data\HistoryEntry;
use Binotel\Laravel\Events\CallCompleted;
use Binotel\Laravel\Models\BinotelCall;
use Binotel\Laravel\Models\BinotelCallHistory;
use Binotel\Laravel\Support\PhoneNumber;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class PersistCompletedCall
{
    public function __construct(private readonly Config $config) {}

    public function handle(CallCompleted $event): void
    {
        $details = $event->payload->callDetails;
        $generalCallId = $details->generalCallId;

        if ($generalCallId === '') {
            return;
        }

        $connection = $this->config->get('binotel.persistence.connection');

        DB::connection(is_string($connection) ? $connection : null)
            ->transaction(function () use ($details, $event, $generalCallId): void {
                $call = BinotelCall::query()->updateOrCreate(
                    ['general_call_id' => $generalCallId],
                    [
                        'call_id'         => $details->callId,
                        'call_type'       => $details->type->value,
                        'start_time'      => $details->startTime,
                        'external_number' => PhoneNumber::normalize($details->externalNumber) ?? $details->externalNumber,
                        'internal_number' => $details->internalNumber,
                        'disposition'     => $details->disposition->value,
                        'waitsec'         => $details->waitsec,
                        'billsec'         => $details->billsec,
                        'customer_id'     => $this->resolveCustomerId($details),
                        'employee_id'     => $this->resolveEmployeeId($details->internalNumber),
                        'pbx_id'          => $this->resolvePbxId($event->payload->raw['pbxNumber'] ?? null),
                        'payload'         => $event->payload->raw,
                    ],
                );

                $this->syncHistory($call, $details->history);
            });
    }

    /**
     * @param iterable<HistoryEntry> $history
     */
    private function syncHistory(BinotelCall $call, iterable $history): void
    {
        BinotelCallHistory::query()->where('binotel_call_id', $call->getKey())->delete();

        foreach ($history as $entry) {
            BinotelCallHistory::query()->create([
                'binotel_call_id' => $call->getKey(),
                'internal_number' => $entry->internalNumber,
                'external_number' => PhoneNumber::normalize($entry->externalNumber) ?? $entry->externalNumber,
                'employee_id'     => $this->resolveEmployeeId($entry->internalNumber),
                'waitsec'         => $entry->waitsec,
                'billsec'         => $entry->billsec,
                'disposition'     => $entry->disposition,
                'start_time'      => $entry->startTime,
                'end_time'        => $entry->endTime,
            ]);
        }
    }

    private function resolveCustomerId(CallDetails $details): int|string|null
    {
        $class = $this->config->get('binotel.persistence.customer_class');
        if (! is_string($class) || $class === '' || ! class_exists($class)) {
            return null;
        }

        $phone = PhoneNumber::normalize($details->externalNumber);
        if ($phone === null) {
            return null;
        }

        $column = (string) $this->config->get('binotel.persistence.resolve.customer_phone_column', 'phone');

        /** @var class-string<Model> $class */
        $row = $class::query()->where($column, $phone)->orWhere($column, $details->externalNumber)->first();

        return $row?->getKey();
    }

    private function resolveEmployeeId(?string $internalNumber): int|string|null
    {
        if ($internalNumber === null || $internalNumber === '') {
            return null;
        }

        $class = $this->config->get('binotel.persistence.employee_class');
        if (! is_string($class) || $class === '' || ! class_exists($class)) {
            return null;
        }

        $column = (string) $this->config->get('binotel.persistence.resolve.employee_internal_column', 'binotel_internal_number');

        /** @var class-string<Model> $class */
        $row = $class::query()->where($column, $internalNumber)->first();

        return $row?->getKey();
    }

    private function resolvePbxId(?string $pbxNumber): int|string|null
    {
        if ($pbxNumber === null || $pbxNumber === '') {
            return null;
        }

        $class = $this->config->get('binotel.persistence.pbx_class');
        if (! is_string($class) || $class === '' || ! class_exists($class)) {
            return null;
        }

        $column = (string) $this->config->get('binotel.persistence.resolve.pbx_number_column', 'pbx_number');

        /** @var class-string<Model> $class */
        $row = $class::query()->where($column, $pbxNumber)->first();

        return $row?->getKey();
    }
}
