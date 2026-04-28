<?php

declare(strict_types=1);

namespace Binotel\Laravel\Contracts;

interface BinotelClient
{
    /**
     * Виконує POST-запит до Binotel REST API.
     *
     * @param  string $endpoint  без base URL та без `.json` суфіксу (напр. `calls/internal-number-to-external-number`)
     * @param  array<string,mixed> $params
     * @return array<string,mixed>  decoded JSON response
     *
     * @throws \Binotel\Laravel\Exceptions\ApiException             status !== 'success'
     * @throws \Binotel\Laravel\Exceptions\AuthenticationException  при відсутніх credentials
     */
    public function post(string $endpoint, array $params = []): array;
}
