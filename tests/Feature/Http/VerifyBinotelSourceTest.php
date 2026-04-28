<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests\Feature\Http;

use Binotel\Laravel\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class VerifyBinotelSourceTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('binotel.webhooks.verify_ip', true);
        $app['config']->set('binotel.webhooks.allowed_ips', ['1.2.3.4']);
    }

    #[Test]
    public function it_blocks_non_whitelisted_ip(): void
    {
        $response = $this->call(
            'POST',
            'binotel/webhooks/call-completed',
            ['requestType' => 'x'],
            [],
            [],
            ['REMOTE_ADDR' => '8.8.8.8'],
        );

        $response->assertStatus(403);
    }

    #[Test]
    public function it_allows_whitelisted_ip(): void
    {
        $response = $this->call(
            'POST',
            'binotel/webhooks/call-completed',
            ['requestType' => 'apiCallCompleted', 'callDetails' => []],
            [],
            [],
            ['REMOTE_ADDR' => '1.2.3.4'],
        );

        $response->assertOk();
    }
}
