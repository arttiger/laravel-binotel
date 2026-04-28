<?php

declare(strict_types=1);

namespace Binotel\Laravel;

use Binotel\Laravel\Contracts\BinotelClient;
use Binotel\Laravel\Services\CallService;
use Binotel\Laravel\Services\CustomerService;
use Binotel\Laravel\Services\SettingsService;
use Binotel\Laravel\Services\StatsService;

/**
 * Корінь публічного API. Доступний через фасад Binotel:: або через DI як
 * \Binotel\Laravel\BinotelManager.
 */
final class BinotelManager
{
    private ?CallService $calls = null;
    private ?StatsService $stats = null;
    private ?CustomerService $customers = null;
    private ?SettingsService $settings = null;

    public function __construct(private readonly BinotelClient $client) {}

    public function calls(): CallService
    {
        return $this->calls ??= new CallService($this->client);
    }

    public function stats(): StatsService
    {
        return $this->stats ??= new StatsService($this->client);
    }

    public function customers(): CustomerService
    {
        return $this->customers ??= new CustomerService($this->client);
    }

    public function settings(): SettingsService
    {
        return $this->settings ??= new SettingsService($this->client);
    }

    public function client(): BinotelClient
    {
        return $this->client;
    }
}
