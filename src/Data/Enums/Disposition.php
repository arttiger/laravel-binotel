<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Enums;

/**
 * Стани дзвінка з відповіді Binotel.
 * Якщо приходить значення поза цим переліком — буде використано Disposition::Other
 * через Disposition::fromMixed().
 */
enum Disposition: string
{
    case Online = 'ONLINE';
    case Answer = 'ANSWER';
    case NoAnswer = 'NO ANSWER';
    case Busy = 'BUSY';
    case Failed = 'FAILED';
    case Cancel = 'CANCEL';
    case Voicemail = 'VOICEMAIL';
    case Ringing = 'RINGING';
    case Empty = '';
    case Other = '__OTHER__';

    public static function fromMixed(mixed $value): self
    {
        $value = is_string($value) ? $value : '';

        return self::tryFrom($value) ?? self::Other;
    }
}
