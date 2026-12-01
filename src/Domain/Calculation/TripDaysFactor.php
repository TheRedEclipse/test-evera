<?php

declare(strict_types=1);

namespace App\Domain\Calculation;

final readonly class TripDaysFactor implements PremiumFactorInterface
{
    public function apply(PremiumContext $context, float $amount): float
    {
        return $amount * $context->tripPeriod->days();
    }
}
