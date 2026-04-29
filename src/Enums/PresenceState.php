<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Enums;

enum PresenceState: string
{
    case Active = 'active';
    case WorkInCrm = 'work in crm';
    case BreakInWork = 'break in work';
    case Inactive = 'inactive';
}
