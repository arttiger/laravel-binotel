<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests\Unit\Data;

use Binotel\Laravel\Data\CallDetails;
use Binotel\Laravel\Data\Enums\CallType;
use Binotel\Laravel\Data\Enums\Disposition;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CallDetailsTest extends TestCase
{
    #[Test]
    public function it_parses_typical_call_details_payload(): void
    {
        $payload = [
            'callID'         => '12345',
            'generalCallID'  => '22661563',
            'callType'       => 0,
            'startTime'      => 1370034000,
            'externalNumber' => '0443334023',
            'internalNumber' => '910',
            'disposition'    => 'ANSWER',
            'waitsec'        => 5,
            'billsec'        => 120,
            'historyData'    => [
                ['internalNumber' => '910', 'externalNumber' => '0443334023', 'startTime' => 1370034001],
            ],
        ];

        $details = CallDetails::fromArray($payload);

        $this->assertSame('22661563', $details->generalCallId);
        $this->assertSame('12345', $details->callId);
        $this->assertSame(CallType::Incoming, $details->type);
        $this->assertSame(1370034000, $details->startTime->getTimestamp());
        $this->assertSame('0443334023', $details->externalNumber);
        $this->assertSame('910', $details->internalNumber);
        $this->assertSame(Disposition::Answer, $details->disposition);
        $this->assertSame(125, $details->durationSeconds());
        $this->assertCount(1, $details->history);
        $this->assertTrue($details->isAnswered());
    }

    #[Test]
    public function it_handles_unknown_disposition(): void
    {
        $details = CallDetails::fromArray([
            'generalCallID' => '1',
            'callType'      => 1,
            'startTime'     => 0,
            'disposition'   => 'WEIRD_NEW_STATUS',
        ]);

        $this->assertSame(Disposition::Other, $details->disposition);
        $this->assertSame(CallType::Outgoing, $details->type);
    }
}
