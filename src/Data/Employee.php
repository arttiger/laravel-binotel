<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data;

final readonly class Employee
{
    /**
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public string $id,
        public ?string $internalNumber,
        public string $name,
        public ?string $email,
        public ?string $presenceState,
        public array $raw = [],
    ) {}

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['employeeID'] ?? $data['id'] ?? ''),
            internalNumber: isset($data['internalNumber']) ? (string) $data['internalNumber'] : null,
            name: (string) ($data['name'] ?? ''),
            email: isset($data['email']) ? (string) $data['email'] : null,
            presenceState: isset($data['presenceState']) ? (string) $data['presenceState'] : null,
            raw: $data,
        );
    }
}
