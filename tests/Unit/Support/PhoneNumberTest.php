<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests\Unit\Support;

use Binotel\Laravel\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PhoneNumberTest extends TestCase
{
    public static function normalizeProvider(): iterable
    {
        yield 'already E.164'         => ['+380443334023', '+380443334023'];
        yield '00 prefix'             => ['00380443334023', '+380443334023'];
        yield 'UA local 0XXXXXXXXX'   => ['0443334023', '+380443334023'];
        yield 'with spaces'           => ['+380 (44) 333-40-23', '+380443334023'];
        yield 'no plus 380...'        => ['380443334023', '+380443334023'];
        yield 'just 9 digits NSN'     => ['443334023', '+380443334023'];
        yield 'null'                  => [null, null];
        yield 'empty'                 => ['', null];
        yield 'just plus'             => ['+', null];
    }

    #[Test]
    #[DataProvider('normalizeProvider')]
    public function it_normalizes_phone(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($input));
    }

    #[Test]
    public function it_compares_numbers_in_different_formats(): void
    {
        $this->assertTrue(PhoneNumber::equals('+380443334023', '0443334023'));
        $this->assertTrue(PhoneNumber::equals('380443334023', '0443334023'));
        $this->assertFalse(PhoneNumber::equals('0443334023', '0443334024'));
    }

    #[Test]
    public function it_validates_format(): void
    {
        $this->assertTrue(PhoneNumber::isValid('0443334023'));
        $this->assertFalse(PhoneNumber::isValid(''));
        $this->assertFalse(PhoneNumber::isValid('123'));
    }
}
