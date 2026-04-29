<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Webhook;

use Binotel\Laravel\Data\Enums\Disposition;

/**
 * Webhook `hangupTheCall` — дзвінок завершено (швидко, ще до повної аналітики apiCallCompleted).
 */
final readonly class CallHungUpPayload
{
    /**
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public string $requestType,
        public string $generalCallId,
        public int $billsec,
        public Disposition $disposition,
        public ?string $method,
        public array $raw = [],
    ) {}

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            requestType: (string) ($data['requestType'] ?? ''),
            generalCallId: (string) ($data['generalCallID'] ?? ''),
            billsec: (int) ($data['billsec'] ?? 0),
            disposition: Disposition::fromMixed($data['disposition'] ?? ''),
            method: isset($data['method']) ? (string) $data['method'] : null,
            raw: $data,
        );
    }
}
