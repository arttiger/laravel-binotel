<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests\Feature\Services;

use Binotel\Laravel\Data\CallDetails;
use Binotel\Laravel\Data\CallRecord;
use Binotel\Laravel\Facades\Binotel;
use Binotel\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;

final class StatsServiceTest extends TestCase
{
    #[Test]
    public function it_returns_call_details_keyed_by_general_call_id(): void
    {
        Http::fake([
            'api.binotel.com/api/4.0/stats/call-details.json' => Http::response([
                'status'      => 'success',
                'callDetails' => [
                    '2255713' => [
                        'callID'         => 'a1',
                        'generalCallID'  => '2255713',
                        'callType'       => 0,
                        'startTime'      => 1700000000,
                        'externalNumber' => '0443334023',
                        'disposition'    => 'ANSWER',
                    ],
                ],
            ]),
        ]);

        $result = Binotel::stats()->callDetails(['2255713']);

        $this->assertArrayHasKey('2255713', $result);
        $this->assertInstanceOf(CallDetails::class, $result['2255713']);
        $this->assertSame('0443334023', $result['2255713']->externalNumber);
    }

    #[Test]
    public function it_returns_call_record_url(): void
    {
        Http::fake([
            'api.binotel.com/api/4.0/stats/call-record.json' => Http::response([
                'status' => 'success',
                'url'    => 'https://api.binotel.com/records/abc.mp3',
            ]),
        ]);

        $record = Binotel::stats()->callRecord('12501059');

        $this->assertInstanceOf(CallRecord::class, $record);
        $this->assertSame('https://api.binotel.com/records/abc.mp3', $record->url);
    }
}
