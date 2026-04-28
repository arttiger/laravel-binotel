<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data;

/**
 * Рядок з масиву `historyData` у callDetails.
 * Структура поля частково варіюється між сценаріями (incoming/outgoing/transfer),
 * тому невідомі поля зберігаємо у $extra.
 */
final readonly class HistoryEntry
{
    /**
     * @param array<string,mixed> $extra
     */
    public function __construct(
        public ?string $internalNumber = null,
        public ?string $externalNumber = null,
        public ?int $startTime = null,
        public ?int $endTime = null,
        public ?int $waitsec = null,
        public ?int $billsec = null,
        public ?string $disposition = null,
        public array $extra = [],
    ) {}

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            internalNumber: self::str($data['internalNumber'] ?? null),
            externalNumber: self::str($data['externalNumber'] ?? null),
            startTime: self::int($data['startTime'] ?? null),
            endTime: self::int($data['endTime'] ?? null),
            waitsec: self::int($data['waitsec'] ?? null),
            billsec: self::int($data['billsec'] ?? null),
            disposition: self::str($data['disposition'] ?? null),
            extra: array_diff_key($data, array_flip([
                'internalNumber', 'externalNumber', 'startTime', 'endTime',
                'waitsec', 'billsec', 'disposition',
            ])),
        );
    }

    private static function str(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    private static function int(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
