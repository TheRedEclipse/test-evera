<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Model;

use App\Domain\Exception\UnsupportedCurrencyException;
use App\Domain\Model\Currency;
use App\Domain\Model\SupportedCurrencies;
use PHPUnit\Framework\TestCase;

final class CurrencyTest extends TestCase
{
    public function testNormalizesCode(): void
    {
        self::assertSame('EUR', Currency::fromCode(' eur ')->code);
    }

    public function testRejectsInvalidCode(): void
    {
        $this->expectException(UnsupportedCurrencyException::class);

        Currency::fromCode('EURO');
    }

    public function testSupportedCurrenciesRejectsUnknownCode(): void
    {
        $supported = new SupportedCurrencies(['EUR', 'USD']);
        $supported->assertSupported(Currency::fromCode('usd'));

        $this->expectException(UnsupportedCurrencyException::class);

        $supported->assertSupported(Currency::fromCode('GBP'));
    }
}
