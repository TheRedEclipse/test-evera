<?php

declare(strict_types=1);

namespace App\Domain\Service;

use App\Domain\Calculation\PremiumContext;
use App\Domain\Calculation\PremiumFactorInterface;
use App\Domain\Model\PremiumCalculation;
use App\Domain\Model\SupportedCurrencies;
use App\Domain\Port\DailyRateProviderInterface;
use App\Domain\Port\ExchangeRateProviderInterface;

final readonly class PremiumCalculator implements PremiumCalculatorInterface
{
    /**
     * @param iterable<PremiumFactorInterface> $factors Applied in the given order
     */
    public function __construct(
        private iterable $factors,
        private SupportedCurrencies $supportedCurrencies,
        private DailyRateProviderInterface $dailyRates,
        private ExchangeRateProviderInterface $exchangeRates,
    ) {
    }

    public function calculate(PremiumContext $context): PremiumCalculation
    {
        // Validate the input first, so bad requests never hit the rate source
        $this->supportedCurrencies->assertSupported($context->currency);
        $dailyRate = $this->dailyRates->getRate($context->insuranceSum);

        $amount = 1.0;
        foreach ($this->factors as $factor) {
            $amount = $factor->apply($context, $amount);
        }
        $total = round($amount, 2);

        $exchangeRate = round($this->exchangeRates->getRate($context->currency), 4);

        return new PremiumCalculation(
            totalInCurrency: $total,
            totalInRub: round($total * $exchangeRate, 2),
            days: $context->tripPeriod->days(),
            dailyRate: $dailyRate,
            exchangeRate: $exchangeRate,
            insuranceSum: $context->insuranceSum,
        );
    }
}
