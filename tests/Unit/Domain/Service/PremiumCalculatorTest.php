<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Service;

use App\Domain\Calculation\DailyRateFactor;
use App\Domain\Calculation\PremiumContext;
use App\Domain\Calculation\PremiumFactorInterface;
use App\Domain\Calculation\TripDaysFactor;
use App\Domain\Exception\ExchangeRateUnavailableException;
use App\Domain\Exception\UnsupportedCurrencyException;
use App\Domain\Model\Currency;
use App\Domain\Model\InsuranceSum;
use App\Domain\Model\SupportedCurrencies;
use App\Domain\Model\TripPeriod;
use App\Domain\Port\DailyRateProviderInterface;
use App\Domain\Port\ExchangeRateProviderInterface;
use App\Domain\Service\PremiumCalculator;
use PHPUnit\Framework\TestCase;

final class PremiumCalculatorTest extends TestCase
{
    public function testCalculatesPremiumForSampleTrip(): void
    {
        $calculator = $this->createCalculator(dailyRate: 0.6, exchangeRate: 80.0);

        $result = $calculator->calculate($this->createContext('2025-10-01', '2025-10-03', 30000, 'EUR'));

        self::assertSame(1.8, $result->totalInCurrency);
        self::assertSame(144.0, $result->totalInRub);
        self::assertSame(3, $result->days);
        self::assertSame(0.6, $result->dailyRate);
        self::assertSame(80.0, $result->exchangeRate);
        self::assertSame(30000, $result->insuranceSum->amount);
    }

    public function testRoundsMoneyToTwoDecimalsAndRateToFour(): void
    {
        $calculator = $this->createCalculator(dailyRate: 0.8, exchangeRate: 91.234567);

        $result = $calculator->calculate($this->createContext('2025-10-01', '2025-10-07', 50000, 'USD'));

        self::assertSame(5.6, $result->totalInCurrency);
        self::assertSame(91.2346, $result->exchangeRate);
        self::assertSame(510.91, $result->totalInRub);
    }

    public function testAppliesAllFactors(): void
    {
        $doubling = new class () implements PremiumFactorInterface {
            public function apply(PremiumContext $context, float $amount): float
            {
                return $amount * 2;
            }
        };
        $calculator = $this->createCalculator(dailyRate: 0.6, exchangeRate: 80.0, extraFactors: [$doubling]);

        $result = $calculator->calculate($this->createContext('2025-10-01', '2025-10-03', 30000, 'EUR'));

        self::assertSame(3.6, $result->totalInCurrency);
    }

    public function testDoesNotAskForExchangeRateWhenCurrencyIsUnsupported(): void
    {
        $exchangeRates = $this->createMock(ExchangeRateProviderInterface::class);
        $exchangeRates->expects(self::never())->method('getRate');
        $calculator = $this->createCalculator(dailyRate: 0.6, exchangeRates: $exchangeRates);

        $this->expectException(UnsupportedCurrencyException::class);

        $calculator->calculate($this->createContext('2025-10-01', '2025-10-03', 30000, 'GBP'));
    }

    public function testPropagatesExchangeRateFailure(): void
    {
        $exchangeRates = $this->createStub(ExchangeRateProviderInterface::class);
        $exchangeRates->method('getRate')->willThrowException(ExchangeRateUnavailableException::forCurrency('EUR'));
        $calculator = $this->createCalculator(dailyRate: 0.6, exchangeRates: $exchangeRates);

        $this->expectException(ExchangeRateUnavailableException::class);

        $calculator->calculate($this->createContext('2025-10-01', '2025-10-03', 30000, 'EUR'));
    }

    /**
     * @param list<PremiumFactorInterface> $extraFactors
     */
    private function createCalculator(
        float $dailyRate,
        float $exchangeRate = 1.0,
        ?ExchangeRateProviderInterface $exchangeRates = null,
        array $extraFactors = [],
    ): PremiumCalculator {
        $dailyRates = $this->createStub(DailyRateProviderInterface::class);
        $dailyRates->method('getRate')->willReturn($dailyRate);

        if (null === $exchangeRates) {
            $exchangeRates = $this->createStub(ExchangeRateProviderInterface::class);
            $exchangeRates->method('getRate')->willReturn($exchangeRate);
        }

        return new PremiumCalculator(
            [new DailyRateFactor($dailyRates), new TripDaysFactor(), ...$extraFactors],
            new SupportedCurrencies(['EUR', 'USD']),
            $dailyRates,
            $exchangeRates,
        );
    }

    private function createContext(string $start, string $end, int $sum, string $currency): PremiumContext
    {
        return new PremiumContext(
            InsuranceSum::fromAmount($sum),
            TripPeriod::fromStrings($start, $end),
            Currency::fromCode($currency),
        );
    }
}
