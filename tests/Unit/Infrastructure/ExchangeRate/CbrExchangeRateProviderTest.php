<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\ExchangeRate;

use App\Domain\Exception\ExchangeRateUnavailableException;
use App\Domain\Model\Currency;
use App\Infrastructure\ExchangeRate\CbrExchangeRateProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CbrExchangeRateProviderTest extends TestCase
{
    private const string FEED = <<<'XML'
        <?xml version="1.0" encoding="windows-1251"?>
        <ValCurs Date="01.12.2026" name="Foreign Currency Market">
            <Valute ID="R01235"><NumCode>840</NumCode><CharCode>USD</CharCode><Nominal>1</Nominal><Name>US Dollar</Name><Value>78,5123</Value></Valute>
            <Valute ID="R01239"><NumCode>978</NumCode><CharCode>EUR</CharCode><Nominal>1</Nominal><Name>Euro</Name><Value>91,2346</Value></Valute>
            <Valute ID="R01820"><NumCode>392</NumCode><CharCode>JPY</CharCode><Nominal>100</Nominal><Name>Yen</Name><Value>50,1234</Value></Valute>
        </ValCurs>
        XML;

    public function testReadsRateWithCommaDecimalSeparator(): void
    {
        $provider = $this->createProvider(new MockResponse(self::FEED));

        self::assertSame(91.2346, $provider->getRate(Currency::fromCode('EUR')));
    }

    public function testDividesRateByNominal(): void
    {
        $provider = $this->createProvider(new MockResponse(self::FEED));

        self::assertSame(0.5012, $provider->getRate(Currency::fromCode('JPY')));
    }

    public function testFailsWhenCurrencyIsMissingInFeed(): void
    {
        $provider = $this->createProvider(new MockResponse(self::FEED));

        $this->expectException(ExchangeRateUnavailableException::class);

        $provider->getRate(Currency::fromCode('GBP'));
    }

    public function testFailsOnServerError(): void
    {
        $provider = $this->createProvider(new MockResponse('', ['http_code' => 503]));

        $this->expectException(ExchangeRateUnavailableException::class);

        $provider->getRate(Currency::fromCode('EUR'));
    }

    public function testFailsOnTransportError(): void
    {
        $provider = $this->createProvider(new MockResponse('', ['error' => 'connection refused']));

        $this->expectException(ExchangeRateUnavailableException::class);

        $provider->getRate(Currency::fromCode('EUR'));
    }

    public function testFailsOnBrokenXml(): void
    {
        $provider = $this->createProvider(new MockResponse('<ValCurs><Valute>'));

        $this->expectException(ExchangeRateUnavailableException::class);

        $provider->getRate(Currency::fromCode('EUR'));
    }

    private function createProvider(MockResponse $response): CbrExchangeRateProvider
    {
        return new CbrExchangeRateProvider(new MockHttpClient($response), 'https://cbr.test/daily.xml');
    }
}
