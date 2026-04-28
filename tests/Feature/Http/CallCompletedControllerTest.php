<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests\Feature\Http;

use Binotel\Laravel\Events\CallCompleted;
use Binotel\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;

final class CallCompletedControllerTest extends TestCase
{
    #[Test]
    public function it_dispatches_event_and_returns_success_status(): void
    {
        Event::fake([CallCompleted::class]);

        $response = $this->post('binotel/webhooks/call-completed', [
            'requestType' => 'apiCallCompleted',
            'callDetails' => [
                'callID'         => '1',
                'generalCallID'  => '2255713',
                'callType'       => 0,
                'startTime'      => 1700000000,
                'externalNumber' => '0443334023',
                'disposition'    => 'ANSWER',
            ],
        ]);

        $response->assertOk()->assertExactJson(['status' => 'success']);

        Event::assertDispatched(CallCompleted::class, function (CallCompleted $event): bool {
            return $event->payload->requestType === 'apiCallCompleted'
                && $event->payload->callDetails->generalCallId === '2255713';
        });
    }
}
