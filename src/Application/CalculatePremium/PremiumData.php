<?php

declare(strict_types=1);

namespace App\Application\CalculatePremium;

/**
 * Output of the "calculate premium" use case.
 */
final readonly class PremiumData
{
    public function __construct(
        public float $totalInCurrency,
        public float $totalInRub,
        public int $days,
        public float $dailyRate,
        public float $exchangeRate,
        public int $insuranceSum,
    ) {
    }
}
