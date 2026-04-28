<?php

declare(strict_types=1);

namespace Binotel\Laravel\Exceptions;

class ApiException extends BinotelException
{
    public function __construct(
        string $message,
        public readonly string $endpoint,
        public readonly ?string $apiCode = null,
        public readonly array $response = [],
    ) {
        parent::__construct($message);
    }

    public static function fromResponse(string $endpoint, array $response): self
    {
        $code = isset($response['code']) ? (string) $response['code'] : null;
        $message = (string) ($response['message'] ?? 'Binotel API error');

        return new self(
            message: sprintf('[%s] %s%s', $endpoint, $message, $code !== null ? " (code: {$code})" : ''),
            endpoint: $endpoint,
            apiCode: $code,
            response: $response,
        );
    }
}
