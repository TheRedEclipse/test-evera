<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\ExchangeRate;

use App\Domain\Exception\ExchangeRateUnavailableException;
use App\Domain\Model\Currency;
use App\Domain\Port\ExchangeRateProviderInterface;
use App\Infrastructure\ExchangeRate\CachedExchangeRateProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;

final class CachedExchangeRateProviderTest extends TestCase
{
    public function testAsksInnerProviderOncePerCurrencyAndDay(): void
    {
        $inner = $this->createMock(ExchangeRateProviderInterface::class);
        $inner->expects(self::exactly(2))->method('getRate')->willReturn(80.0);
        $provider = new CachedExchangeRateProvider($inner, new ArrayAdapter(), new MockClock('2026-12-01 10:00:00'));

        $provider->getRate(Currency::fromCode('EUR'));
        $provider->getRate(Currency::fromCode('EUR'));
        $provider->getRate(Currency::fromCode('USD'));
    }

    public function testRefreshesRateOnNextDay(): void
    {
        $inner = $this->createMock(ExchangeRateProviderInterface::class);
        $inner->expects(self::exactly(2))->method('getRate')->willReturn(80.0);
        $clock = new MockClock('2026-12-01 23:59:00');
        $provider = new CachedExchangeRateProvider($inner, new ArrayAdapter(), $clock);

        $provider->getRate(Currency::fromCode('EUR'));
        $clock->modify('+2 minutes');
        $provider->getRate(Currency::fromCode('EUR'));
    }

    public function testDoesNotCacheFailures(): void
    {
        $inner = $this->createMock(ExchangeRateProviderInterface::class);
        $inner->expects(self::exactly(2))
            ->method('getRate')
            ->willReturnOnConsecutiveCalls(
                self::throwException(ExchangeRateUnavailableException::forCurrency('EUR')),
                80.0,
            );
        $provider = new CachedExchangeRateProvider($inner, new ArrayAdapter(), new MockClock('2026-12-01 10:00:00'));

        try {
            $provider->getRate(Currency::fromCode('EUR'));
            self::fail('Exception expected');
        } catch (ExchangeRateUnavailableException) {
        }

        self::assertSame(80.0, $provider->getRate(Currency::fromCode('EUR')));
    }
}
