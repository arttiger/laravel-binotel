<?php

declare(strict_types=1);

namespace Binotel\Laravel\Services;

use Binotel\Laravel\Contracts\BinotelClient;
use Binotel\Laravel\Data\CallDetails;
use Binotel\Laravel\Data\CallRecord;
use DateTimeInterface;

/**
 * Сервіс для категорії stats/* — статистика та історія дзвінків.
 *
 * @see https://api.binotel.com/api/4.0/stats/
 */
final readonly class StatsService
{
    public function __construct(private BinotelClient $client) {}

    /**
     * @return list<CallDetails>
     */
    public function incomingCallsForPeriod(DateTimeInterface|int $start, DateTimeInterface|int $stop): array
    {
        return $this->callDetailsList('stats/incoming-calls-for-period', [
            'startTime' => $this->ts($start),
            'stopTime'  => $this->ts($stop),
        ]);
    }

    /**
     * @return list<CallDetails>
     */
    public function outgoingCallsForPeriod(DateTimeInterface|int $start, DateTimeInterface|int $stop): array
    {
        return $this->callDetailsList('stats/outgoing-calls-for-period', [
            'startTime' => $this->ts($start),
            'stopTime'  => $this->ts($stop),
        ]);
    }

    /**
     * @return list<CallDetails>
     */
    public function calltrackingCallsForPeriod(DateTimeInterface|int $start, DateTimeInterface|int $stop): array
    {
        return $this->callDetailsList('stats/calltracking-calls-for-period', [
            'startTime' => $this->ts($start),
            'stopTime'  => $this->ts($stop),
        ]);
    }

    /**
     * @return list<CallDetails>
     */
    public function allIncomingCallsSince(DateTimeInterface|int $timestamp): array
    {
        return $this->callDetailsList('stats/all-incoming-calls-since', [
            'timestamp' => $this->ts($timestamp),
        ]);
    }

    /**
     * @return list<CallDetails>
     */
    public function allOutgoingCallsSince(DateTimeInterface|int $timestamp): array
    {
        return $this->callDetailsList('stats/all-outgoing-calls-since', [
            'timestamp' => $this->ts($timestamp),
        ]);
    }

    /**
     * @return list<CallDetails>
     */
    public function listOfCallsByInternalNumberForPeriod(
        string $internalNumber,
        DateTimeInterface|int $start,
        DateTimeInterface|int $stop,
    ): array {
        return $this->callDetailsList('stats/list-of-calls-by-internal-number-for-period', [
            'internalNumber' => $internalNumber,
            'startTime'      => $this->ts($start),
            'stopTime'       => $this->ts($stop),
        ]);
    }

    /**
     * @return list<CallDetails>
     */
    public function listOfCallsPerDay(DateTimeInterface|int $dayTimestamp): array
    {
        return $this->callDetailsList('stats/list-of-calls-per-day', [
            'dayInTimestamp' => $this->ts($dayTimestamp),
        ]);
    }

    /**
     * @return list<CallDetails>
     */
    public function listOfCallsForPeriod(DateTimeInterface|int $start, DateTimeInterface|int $stop): array
    {
        return $this->callDetailsList('stats/list-of-calls-for-period', [
            'startTime' => $this->ts($start),
            'stopTime'  => $this->ts($stop),
        ]);
    }

    /**
     * @return list<CallDetails>
     */
    public function listOfLostCallsToday(): array
    {
        return $this->callDetailsList('stats/list-of-lost-calls-today', []);
    }

    /**
     * @return list<CallDetails>
     */
    public function onlineCalls(): array
    {
        return $this->callDetailsList('stats/online-calls', []);
    }

    /**
     * @param  list<string> $externalNumbers
     * @return list<CallDetails>
     */
    public function historyByExternalNumber(array $externalNumbers): array
    {
        return $this->callDetailsList('stats/history-by-external-number', [
            'externalNumbers' => array_values(array_map(strval(...), $externalNumbers)),
        ]);
    }

    /**
     * @return list<CallDetails>
     */
    public function historyByCustomerId(string $customerId): array
    {
        return $this->callDetailsList('stats/history-by-customer-id', [
            'customerID' => $customerId,
        ]);
    }

    /**
     * @return list<CallDetails>
     */
    public function recentCallsByInternalNumber(string $internalNumber): array
    {
        return $this->callDetailsList('stats/recent-calls-by-internal-number', [
            'internalNumber' => $internalNumber,
        ]);
    }

    /**
     * Деталі дзвінків за списком ID.
     *
     * @param  string|list<string> $generalCallIds
     * @return array<string, CallDetails>  ключ — generalCallID
     */
    public function callDetails(string|array $generalCallIds): array
    {
        $ids = is_array($generalCallIds) ? array_values(array_map(strval(...), $generalCallIds)) : $generalCallIds;

        $response = $this->client->post('stats/call-details', [
            'generalCallID' => $ids,
        ]);

        $details = is_array($response['callDetails'] ?? null) ? $response['callDetails'] : [];

        $result = [];
        foreach ($details as $key => $entry) {
            if (is_array($entry) && $entry !== []) {
                $result[(string) $key] = CallDetails::fromArray($entry);
            }
        }

        return $result;
    }

    /**
     * URL для скачування MP3 запису розмови.
     */
    public function callRecord(string $generalCallId): CallRecord
    {
        $response = $this->client->post('stats/call-record', [
            'generalCallID' => $generalCallId,
        ]);

        return new CallRecord(
            generalCallId: $generalCallId,
            url: (string) ($response['url'] ?? ''),
        );
    }

    /**
     * @param  array<string,mixed> $params
     * @return list<CallDetails>
     */
    private function callDetailsList(string $endpoint, array $params): array
    {
        $response = $this->client->post($endpoint, $params);

        $details = is_array($response['callDetails'] ?? null) ? $response['callDetails'] : [];

        $result = [];
        foreach ($details as $entry) {
            if (is_array($entry)) {
                $result[] = CallDetails::fromArray($entry);
            }
        }

        return $result;
    }

    private function ts(DateTimeInterface|int $value): int
    {
        return $value instanceof DateTimeInterface ? $value->getTimestamp() : $value;
    }
}
