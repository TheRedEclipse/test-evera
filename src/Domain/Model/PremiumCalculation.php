<?php

declare(strict_types=1);

namespace App\Domain\Model;

final readonly class PremiumCalculation
{
    public function __construct(
        public float $totalInCurrency,
        public float $totalInRub,
        public int $days,
        public float $dailyRate,
        public float $exchangeRate,
        public InsuranceSum $insuranceSum,
    ) {
    }
}
