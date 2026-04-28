<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data;

final readonly class CallRecord
{
    public function __construct(
        public string $generalCallId,
        public string $url,
    ) {}
}
