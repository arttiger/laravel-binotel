<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests\Feature\Http;

use Binotel\Laravel\Data\Webhook\CallSettingsResponse;
use Binotel\Laravel\Events\IncomingCall;
use Binotel\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;

final class CallSettingsControllerTest extends TestCase
{
    #[Test]
    public function listener_can_attach_customer_data_response(): void
    {
        Event::listen(IncomingCall::class, function (IncomingCall $event): void {
            $event->respondWith(CallSettingsResponse::customer(
                name: 'John Doe',
                linkToCrmUrl: 'https://crm.example.com/contacts/42',
                linkToCrmTitle: 'View',
            ));
        });

        $response = $this->post('binotel/webhooks/call-settings', [
            'requestType'    => 'apiCallSettings',
            'callType'       => 0,
            'externalNumber' => '0443334023',
            'companyID'      => '7',
        ]);

        $response->assertOk()->assertExactJson([
            'customerData' => [
                'name'           => 'John Doe',
                'linkToCrmUrl'   => 'https://crm.example.com/contacts/42',
                'linkToCrmTitle' => 'View',
            ],
        ]);
    }

    #[Test]
    public function listener_can_attach_route_data_response(): void
    {
        Event::listen(IncomingCall::class, function (IncomingCall $event): void {
            $event->respondWith(CallSettingsResponse::route('3810'));
        });

        $response = $this->post('binotel/webhooks/call-settings', [
            'requestType'    => 'apiCallSettings',
            'callType'       => 0,
            'externalNumber' => '0443334023',
        ]);

        $response->assertOk()->assertExactJson([
            'routeData' => ['type' => 'route', 'id' => '3810'],
        ]);
    }

    #[Test]
    public function empty_response_returns_empty_object(): void
    {
        $response = $this->post('binotel/webhooks/call-settings', [
            'requestType' => 'apiCallSettings',
            'callType'    => 0,
        ]);

        $response->assertOk()->assertExactJson([]);
    }
}
