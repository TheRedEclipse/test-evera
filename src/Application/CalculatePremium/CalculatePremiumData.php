<?php

declare(strict_types=1);

namespace App\Application\CalculatePremium;

/**
 * Input of the "calculate premium" use case.
 */
final readonly class CalculatePremiumData
{
    /**
     * @param string $dateFrom Trip start, YYYY-mm-dd
     * @param string $dateTo   Trip end, YYYY-mm-dd
     * @param string $currency Insurance currency code, e.g. EUR
     */
    public function __construct(
        public int $insuranceSum,
        public string $dateFrom,
        public string $dateTo,
        public string $currency,
    ) {
    }
}
