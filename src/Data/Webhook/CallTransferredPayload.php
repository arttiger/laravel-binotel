<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Webhook;

/**
 * Webhook `transferredTheCall` — дзвінок переведено між співробітниками.
 */
final readonly class CallTransferredPayload
{
    /**
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public string $requestType,
        public string $generalCallId,
        public ?string $companyId,
        public ?string $fromInternalNumber,
        public ?string $toInternalNumber,
        public ?string $externalNumber,
        public ?string $pbxNumber,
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
            companyId: isset($data['companyID']) ? (string) $data['companyID'] : null,
            fromInternalNumber: isset($data['fromInternalNumber']) ? (string) $data['fromInternalNumber'] : null,
            toInternalNumber: isset($data['toInternalNumber']) ? (string) $data['toInternalNumber'] : null,
            externalNumber: isset($data['externalNumber']) ? (string) $data['externalNumber'] : null,
            pbxNumber: isset($data['pbxNumber']) ? (string) $data['pbxNumber'] : null,
            raw: $data,
        );
    }
}
