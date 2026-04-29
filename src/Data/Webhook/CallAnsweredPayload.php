<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Webhook;

use Binotel\Laravel\Data\Enums\CallType;

/**
 * Webhook `answeredTheCall` — слухавку взяли.
 */
final readonly class CallAnsweredPayload
{
    /**
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public string $requestType,
        public string $generalCallId,
        public CallType $callType,
        public ?string $companyId,
        public ?string $pbxNumber,
        public ?string $externalNumber,
        public ?string $internalNumber,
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
            callType: CallType::fromMixed($data['callType'] ?? 0),
            companyId: isset($data['companyID']) ? (string) $data['companyID'] : null,
            pbxNumber: isset($data['pbxNumber']) ? (string) $data['pbxNumber'] : null,
            externalNumber: isset($data['externalNumber']) ? (string) $data['externalNumber'] : null,
            internalNumber: isset($data['internalNumber']) ? (string) $data['internalNumber'] : null,
            raw: $data,
        );
    }
}
