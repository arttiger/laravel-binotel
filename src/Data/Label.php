<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data;

final readonly class Label
{
    /**
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public string $id,
        public string $name,
        public array $raw = [],
    ) {}

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? $data['labelID'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            raw: $data,
        );
    }
}
