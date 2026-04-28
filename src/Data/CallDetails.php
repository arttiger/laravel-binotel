<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data;

use Binotel\Laravel\Data\Enums\CallType;
use Binotel\Laravel\Data\Enums\Disposition;
use DateTimeImmutable;

/**
 * Уніфікований DTO для запису дзвінка (відповіді stats/* та callDetails з webhook).
 */
final readonly class CallDetails
{
    /**
     * @param list<HistoryEntry> $history
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public string $generalCallId,
        public ?string $callId,
        public CallType $type,
        public DateTimeImmutable $startTime,
        public ?string $externalNumber,
        public ?string $internalNumber,
        public Disposition $disposition,
        public ?int $waitsec,
        public ?int $billsec,
        public array $history,
        public array $raw = [],
    ) {}

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $history = [];
        if (isset($data['historyData']) && is_array($data['historyData'])) {
            foreach ($data['historyData'] as $entry) {
                if (is_array($entry)) {
                    $history[] = HistoryEntry::fromArray($entry);
                }
            }
        }

        $startTimestamp = (int) ($data['startTime'] ?? 0);

        return new self(
            generalCallId: (string) ($data['generalCallID'] ?? $data['callID'] ?? ''),
            callId: isset($data['callID']) ? (string) $data['callID'] : null,
            type: CallType::fromMixed($data['callType'] ?? 0),
            startTime: (new DateTimeImmutable())->setTimestamp($startTimestamp),
            externalNumber: isset($data['externalNumber']) ? (string) $data['externalNumber'] : null,
            internalNumber: isset($data['internalNumber']) ? (string) $data['internalNumber'] : null,
            disposition: Disposition::fromMixed($data['disposition'] ?? ''),
            waitsec: isset($data['waitsec']) ? (int) $data['waitsec'] : null,
            billsec: isset($data['billsec']) ? (int) $data['billsec'] : null,
            history: $history,
            raw: $data,
        );
    }

    /**
     * Загальна тривалість дзвінка у секундах (waitsec + billsec).
     */
    public function durationSeconds(): int
    {
        return ($this->waitsec ?? 0) + ($this->billsec ?? 0);
    }

    public function isAnswered(): bool
    {
        return ($this->billsec ?? 0) > 0
            && in_array($this->disposition, [Disposition::Answer, Disposition::Online], true);
    }
}
