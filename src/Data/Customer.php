<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data;

final readonly class Customer
{
    /**
     * @param list<string> $numbers
     * @param list<int|string> $labels
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public ?string $id,
        public string $name,
        public array $numbers = [],
        public ?string $description = null,
        public ?string $email = null,
        public ?string $assignedToEmployeeNumber = null,
        public array $labels = [],
        public array $raw = [],
    ) {}

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $numbers = [];
        if (isset($data['numbers']) && is_array($data['numbers'])) {
            foreach ($data['numbers'] as $value) {
                $numbers[] = (string) (is_array($value) ? ($value['number'] ?? '') : $value);
            }
        }

        $labels = [];
        if (isset($data['labels']) && is_array($data['labels'])) {
            foreach ($data['labels'] as $value) {
                $labels[] = is_array($value) ? ($value['id'] ?? $value['labelID'] ?? '') : $value;
            }
        }

        return new self(
            id: isset($data['id']) ? (string) $data['id'] : (isset($data['customerID']) ? (string) $data['customerID'] : null),
            name: (string) ($data['name'] ?? ''),
            numbers: array_values(array_filter($numbers, static fn ($n) => $n !== '')),
            description: isset($data['description']) ? (string) $data['description'] : null,
            email: isset($data['email']) ? (string) $data['email'] : null,
            assignedToEmployeeNumber: isset($data['assignedToEmployeeNumber'])
                ? (string) $data['assignedToEmployeeNumber']
                : null,
            labels: $labels,
            raw: $data,
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function toCreatePayload(): array
    {
        return array_filter([
            'name'                     => $this->name,
            'numbers'                  => $this->numbers,
            'description'              => $this->description,
            'email'                    => $this->email,
            'assignedToEmployeeNumber' => $this->assignedToEmployeeNumber,
        ], static fn ($v) => $v !== null && $v !== '');
    }
}
