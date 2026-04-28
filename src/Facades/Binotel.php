<?php

declare(strict_types=1);

namespace Binotel\Laravel\Facades;

use Binotel\Laravel\BinotelManager;
use Binotel\Laravel\Services\CallService;
use Binotel\Laravel\Services\CustomerService;
use Binotel\Laravel\Services\SettingsService;
use Binotel\Laravel\Services\StatsService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static CallService     calls()
 * @method static StatsService    stats()
 * @method static CustomerService customers()
 * @method static SettingsService settings()
 *
 * @see BinotelManager
 */
final class Binotel extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return BinotelManager::class;
    }
}
