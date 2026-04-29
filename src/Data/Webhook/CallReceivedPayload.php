<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Webhook;

use Binotel\Laravel\Data\Enums\CallType;

/**
 * Webhook `receivedTheCall` — Binotel шле, коли дзвінок щойно поступив на PBX (ringing).
 */
final readonly class CallReceivedPayload
{
    /**
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public string $requestType,
        public string $generalCallId,
        public CallType $callType,
        public ?string $companyId,
        public ?string $method,
        public ?string $didNumber,
        public ?string $did,
        public ?string $srcNumber,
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
            method: isset($data['method']) ? (string) $data['method'] : null,
            didNumber: isset($data['didNumber']) ? (string) $data['didNumber'] : null,
            did: isset($data['did']) ? (string) $data['did'] : null,
            srcNumber: isset($data['srcNumber']) ? (string) $data['srcNumber'] : null,
            pbxNumber: isset($data['pbxNumber']) ? (string) $data['pbxNumber'] : null,
            externalNumber: isset($data['externalNumber']) ? (string) $data['externalNumber'] : null,
            internalNumber: isset($data['internalNumber']) ? (string) $data['internalNumber'] : null,
            raw: $data,
        );
    }
}
