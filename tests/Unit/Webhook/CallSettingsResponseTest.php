<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests\Unit\Webhook;

use Binotel\Laravel\Data\Webhook\CallSettingsResponse;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CallSettingsResponseTest extends TestCase
{
    #[Test]
    public function customer_response_omits_empty_fields(): void
    {
        $response = CallSettingsResponse::customer(
            name: 'Acme',
            linkToCrmUrl: 'https://example.com/x',
        );

        $this->assertSame([
            'customerData' => [
                'name'         => 'Acme',
                'linkToCrmUrl' => 'https://example.com/x',
            ],
        ], $response->toArray());
    }

    #[Test]
    public function route_response_serializes_correctly(): void
    {
        $response = CallSettingsResponse::route('3810');

        $this->assertSame([
            'routeData' => ['type' => 'route', 'id' => '3810'],
        ], $response->toArray());
    }

    #[Test]
    public function variables_response_serializes_correctly(): void
    {
        $response = CallSettingsResponse::withVariables(['orderId' => '42']);

        $this->assertSame([
            'variables' => ['orderId' => '42'],
        ], $response->toArray());
    }

    #[Test]
    public function default_response_is_empty(): void
    {
        $response = new CallSettingsResponse();

        $this->assertTrue($response->isEmpty());
    }
}
