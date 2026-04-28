<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests\Feature\Services;

use Binotel\Laravel\Events\OutboundCallInitiated;
use Binotel\Laravel\Exceptions\ApiException;
use Binotel\Laravel\Facades\Binotel;
use Binotel\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;

final class CallServiceTest extends TestCase
{
    #[Test]
    public function it_initiates_internal_to_external_call_and_dispatches_event(): void
    {
        Event::fake([OutboundCallInitiated::class]);

        Http::fake([
            'api.binotel.com/api/4.0/calls/internal-number-to-external-number.json' => Http::response([
                'status'        => 'success',
                'generalCallID' => '99999',
            ]),
        ]);

        $callId = Binotel::calls()->internalToExternal('910', '0443334023');

        $this->assertSame('99999', $callId);

        Event::assertDispatched(OutboundCallInitiated::class, function (OutboundCallInitiated $event): bool {
            return $event->generalCallId === '99999'
                && $event->endpoint === 'calls/internal-number-to-external-number';
        });

        Http::assertSent(function ($request): bool {
            $body = $request->data();

            return $request->method() === 'POST'
                && str_ends_with($request->url(), 'calls/internal-number-to-external-number.json')
                && ($body['internalNumber'] ?? null) === '910'
                && ($body['externalNumber'] ?? null) === '0443334023'
                && ($body['key'] ?? null) === 'test-key'
                && ($body['secret'] ?? null) === 'test-secret';
        });
    }

    #[Test]
    public function it_throws_api_exception_on_error_response(): void
    {
        Http::fake([
            'api.binotel.com/*' => Http::response([
                'status'  => 'error',
                'code'    => 1001,
                'message' => 'Invalid number',
            ]),
        ]);

        $this->expectException(ApiException::class);

        Binotel::calls()->internalToExternal('910', 'invalid');
    }

    #[Test]
    public function it_hangs_up_call(): void
    {
        Http::fake([
            'api.binotel.com/api/4.0/calls/hangup-call.json' => Http::response([
                'status' => 'success',
            ]),
        ]);

        $response = Binotel::calls()->hangup('22661891');

        $this->assertSame('success', $response['status']);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), 'hangup-call.json')
            && $r->data()['generalCallID'] === '22661891');
    }
}
