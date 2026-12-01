<?php

declare(strict_types=1);

namespace App\Domain\Port;

use App\Domain\Exception\UnsupportedInsuranceSumException;
use App\Domain\Model\InsuranceSum;

interface DailyRateProviderInterface
{
    /**
     * @return float Coefficient of one trip day
     *
     * @throws UnsupportedInsuranceSumException When there is no rate for the sum
     */
    public function getRate(InsuranceSum $sum): float;
}
