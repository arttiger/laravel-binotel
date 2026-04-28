<?php

declare(strict_types=1);

namespace Binotel\Laravel\Http;

use Binotel\Laravel\Contracts\BinotelClient;
use Binotel\Laravel\Exceptions\ApiException;
use Binotel\Laravel\Exceptions\AuthenticationException;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Psr\Log\LoggerInterface;

final class BinotelHttpClient implements BinotelClient
{
    public function __construct(
        private readonly Factory $http,
        private readonly Config $config,
        private readonly LoggerInterface $logger,
    ) {}

    public function post(string $endpoint, array $params = []): array
    {
        $key = (string) $this->config->get('binotel.credentials.key');
        $secret = (string) $this->config->get('binotel.credentials.secret');

        if ($key === '' || $secret === '') {
            throw new AuthenticationException(
                'Binotel API credentials are missing. Set BINOTEL_KEY and BINOTEL_SECRET.'
            );
        }

        $url = $this->buildUrl($endpoint);

        $payload = $params + [
            'key'    => $key,
            'secret' => $secret,
        ];

        try {
            $response = $this->pendingRequest()->post($url, $payload);
        } catch (ConnectionException $e) {
            $this->log('error', 'Binotel API connection failed', [
                'endpoint' => $endpoint,
                'error'    => $e->getMessage(),
            ]);

            throw new ApiException(
                message: "Binotel API connection failed: {$e->getMessage()}",
                endpoint: $endpoint,
                apiCode: null,
                response: [],
            );
        }

        $decoded = $response->json();

        if (! is_array($decoded)) {
            throw new ApiException(
                message: "Invalid Binotel API response (not JSON): {$response->body()}",
                endpoint: $endpoint,
            );
        }

        $status = $decoded['status'] ?? null;

        if ($status !== 'success') {
            $this->log('warning', 'Binotel API returned non-success status', [
                'endpoint' => $endpoint,
                'status'   => $status,
                'response' => $decoded,
            ]);

            throw ApiException::fromResponse($endpoint, $decoded);
        }

        return $decoded;
    }

    private function pendingRequest(): PendingRequest
    {
        $timeout = (int) $this->config->get('binotel.http.timeout', 10);
        $times = (int) $this->config->get('binotel.http.retry.times', 3);
        $sleep = (int) $this->config->get('binotel.http.retry.sleep_ms', 200);

        return $this->http
            ->asJson()
            ->acceptJson()
            ->timeout($timeout)
            ->retry($times, $sleep, throw: false);
    }

    private function buildUrl(string $endpoint): string
    {
        $base = rtrim((string) $this->config->get('binotel.http.base_url', 'https://api.binotel.com/api/4.0/'), '/');
        $endpoint = ltrim($endpoint, '/');

        return "{$base}/{$endpoint}.json";
    }

    private function log(string $level, string $message, array $context = []): void
    {
        if (! $this->config->get('binotel.logging.enabled', true)) {
            return;
        }

        $this->logger->log($level, "[binotel] {$message}", $context);
    }
}
