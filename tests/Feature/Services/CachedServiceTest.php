<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests\Feature\Services;

use Binotel\Laravel\Facades\Binotel;
use Binotel\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;

final class CachedServiceTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
    }

    #[Test]
    public function it_caches_employees_for_specified_seconds(): void
    {
        Http::fake([
            'api.binotel.com/api/4.0/settings/list-of-employees.json' => Http::sequence()
                ->push(['status' => 'success', 'listOfEmployees' => [['employeeID' => '1', 'name' => 'A']]])
                ->push(['status' => 'success', 'listOfEmployees' => [['employeeID' => '2', 'name' => 'B']]]),
        ]);

        $first = Binotel::settings()->cached(60)->employees();
        $second = Binotel::settings()->cached(60)->employees();

        $this->assertCount(1, $first);
        $this->assertSame('1', $first[0]->id);
        $this->assertSame('1', $second[0]->id, 'Second call must come from cache');

        Http::assertSentCount(1);
    }

    #[Test]
    public function uncached_call_hits_api_each_time(): void
    {
        Http::fake([
            'api.binotel.com/api/4.0/settings/list-of-employees.json' => Http::response([
                'status' => 'success',
                'listOfEmployees' => [['employeeID' => '1', 'name' => 'A']],
            ]),
        ]);

        Binotel::settings()->employees();
        Binotel::settings()->employees();

        Http::assertSentCount(2);
    }

    #[Test]
    public function cache_can_be_flushed_via_underlying_store(): void
    {
        Http::fake([
            'api.binotel.com/api/4.0/settings/list-of-employees.json' => Http::sequence()
                ->push(['status' => 'success', 'listOfEmployees' => []])
                ->push(['status' => 'success', 'listOfEmployees' => [['employeeID' => '5', 'name' => 'X']]]),
        ]);

        Binotel::settings()->cached(60)->employees();
        Cache::flush();
        $second = Binotel::settings()->cached(60)->employees();

        $this->assertCount(1, $second);
    }
}
