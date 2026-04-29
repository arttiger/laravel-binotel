<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Enums;

enum CallType: int
{
    case Incoming = 0;
    case Outgoing = 1;

    public static function fromMixed(mixed $value): self
    {
        return self::from((int) $value);
    }
}
