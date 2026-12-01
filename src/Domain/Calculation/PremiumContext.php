<?php

declare(strict_types=1);

namespace App\Domain\Calculation;

use App\Domain\Model\Currency;
use App\Domain\Model\InsuranceSum;
use App\Domain\Model\TripPeriod;

/**
 * Everything a premium factor may need to know about the request.
 */
final readonly class PremiumContext
{
    public function __construct(
        public InsuranceSum $insuranceSum,
        public TripPeriod $tripPeriod,
        public Currency $currency,
    ) {
    }
}
