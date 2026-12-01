<?php

declare(strict_types=1);

namespace App\Domain\Calculation;

use App\Domain\Port\DailyRateProviderInterface;

final readonly class DailyRateFactor implements PremiumFactorInterface
{
    public function __construct(
        private DailyRateProviderInterface $dailyRates,
    ) {
    }

    public function apply(PremiumContext $context, float $amount): float
    {
        return $amount * $this->dailyRates->getRate($context->insuranceSum);
    }
}
