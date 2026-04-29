<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests\Feature\Http;

use Binotel\Laravel\Data\Webhook\CallSettingsResponse;
use Binotel\Laravel\Events\CallAnswered;
use Binotel\Laravel\Events\CallCompleted;
use Binotel\Laravel\Events\CallHungUp;
use Binotel\Laravel\Events\CallReceived;
use Binotel\Laravel\Events\CallTransferred;
use Binotel\Laravel\Events\IncomingCall;
use Binotel\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;

final class UnifiedWebhookControllerTest extends TestCase
{
    #[Test]
    public function it_dispatches_call_received_event(): void
    {
        Event::fake([CallReceived::class]);

        $this->post('binotel/webhooks', [
            'requestType'    => 'receivedTheCall',
            'generalCallID'  => '12345',
            'callType'       => 0,
            'externalNumber' => '0443334023',
            'pbxNumber'      => '0443334000',
        ])->assertOk()->assertExactJson(['status' => 'success']);

        Event::assertDispatched(CallReceived::class, fn (CallReceived $e) => $e->payload->generalCallId === '12345');
    }

    #[Test]
    public function it_dispatches_call_answered_event(): void
    {
        Event::fake([CallAnswered::class]);

        $this->post('binotel/webhooks', [
            'requestType'    => 'answeredTheCall',
            'generalCallID'  => '12345',
            'callType'       => 0,
            'internalNumber' => '910',
        ])->assertOk();

        Event::assertDispatched(CallAnswered::class);
    }

    #[Test]
    public function it_dispatches_call_hung_up_event(): void
    {
        Event::fake([CallHungUp::class]);

        $this->post('binotel/webhooks', [
            'requestType'   => 'hangupTheCall',
            'generalCallID' => '12345',
            'billsec'       => 42,
            'disposition'   => 'ANSWER',
        ])->assertOk();

        Event::assertDispatched(CallHungUp::class, fn (CallHungUp $e) => $e->payload->billsec === 42);
    }

    #[Test]
    public function it_dispatches_call_transferred_event(): void
    {
        Event::fake([CallTransferred::class]);

        $this->post('binotel/webhooks', [
            'requestType'        => 'transferredTheCall',
            'generalCallID'      => '12345',
            'fromInternalNumber' => '910',
            'toInternalNumber'   => '912',
        ])->assertOk();

        Event::assertDispatched(CallTransferred::class);
    }

    #[Test]
    public function it_dispatches_call_completed_event(): void
    {
        Event::fake([CallCompleted::class]);

        $this->post('binotel/webhooks', [
            'requestType' => 'apiCallCompleted',
            'callDetails' => [
                'generalCallID' => '99',
                'callType'      => 1,
                'startTime'     => 1700000000,
                'disposition'   => 'ANSWER',
            ],
        ])->assertOk()->assertExactJson(['status' => 'success']);

        Event::assertDispatched(CallCompleted::class);
    }

    #[Test]
    public function it_handles_synchronous_call_settings_with_listener_response(): void
    {
        Event::listen(IncomingCall::class, function (IncomingCall $event): void {
            $event->respondWith(CallSettingsResponse::customer(name: 'Acme Corp'));
        });

        $response = $this->post('binotel/webhooks', [
            'requestType'    => 'apiCallSettings',
            'callType'       => 0,
            'externalNumber' => '0443334023',
        ]);

        $response->assertOk()->assertExactJson([
            'customerData' => ['name' => 'Acme Corp'],
        ]);
    }

    #[Test]
    public function it_returns_400_for_missing_request_type(): void
    {
        $this->post('binotel/webhooks', [])->assertStatus(400);
    }

    #[Test]
    public function it_acks_unknown_request_types(): void
    {
        $this->post('binotel/webhooks', [
            'requestType' => 'someNewBinotelEvent',
        ])->assertOk()->assertExactJson(['status' => 'success']);
    }
}
