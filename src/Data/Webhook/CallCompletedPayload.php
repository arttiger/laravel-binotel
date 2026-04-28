<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Webhook;

use Binotel\Laravel\Data\CallDetails;

/**
 * Payload, який Binotel POSTить на webhook api-call-completed.
 * Формат — application/x-www-form-urlencoded; ключ `callDetails` приходить як
 * масив (PHP десеріалізує його з form-encoded).
 */
final readonly class CallCompletedPayload
{
    /**
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public string $requestType,
        public CallDetails $callDetails,
        public array $raw = [],
    ) {}

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $details = isset($data['callDetails']) && is_array($data['callDetails'])
            ? $data['callDetails']
            : [];

        return new self(
            requestType: (string) ($data['requestType'] ?? ''),
            callDetails: CallDetails::fromArray($details),
            raw: $data,
        );
    }
}
