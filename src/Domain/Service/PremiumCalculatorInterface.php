<?php

declare(strict_types=1);

namespace App\Domain\Service;

use App\Domain\Calculation\PremiumContext;
use App\Domain\Exception\ExchangeRateUnavailableException;
use App\Domain\Exception\InvalidInputException;
use App\Domain\Model\PremiumCalculation;

interface PremiumCalculatorInterface
{
    /**
     * @throws InvalidInputException            When the context is not supported
     * @throws ExchangeRateUnavailableException When the exchange rate cannot be obtained
     */
    public function calculate(PremiumContext $context): PremiumCalculation;
}
