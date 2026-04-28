<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Webhook;

use Binotel\Laravel\Data\Enums\CallType;

/**
 * Payload, який Binotel POSTить на api-call-settings webhook (синхронний хук).
 */
final readonly class CallSettingsPayload
{
    /**
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public string $requestType,
        public CallType $callType,
        public ?string $externalNumber,
        public ?string $internalNumber,
        public ?string $pbxNumber,
        public ?string $companyId,
        public array $raw = [],
    ) {}

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            requestType: (string) ($data['requestType'] ?? ''),
            callType: CallType::fromMixed($data['callType'] ?? 0),
            externalNumber: isset($data['externalNumber']) ? (string) $data['externalNumber'] : null,
            internalNumber: isset($data['internalNumber']) ? (string) $data['internalNumber'] : null,
            pbxNumber: isset($data['pbxNumber']) ? (string) $data['pbxNumber'] : null,
            companyId: isset($data['companyID']) ? (string) $data['companyID'] : null,
            raw: $data,
        );
    }
}
