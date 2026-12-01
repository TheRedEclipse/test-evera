<?php

declare(strict_types=1);

namespace App\Application\CalculatePremium;

use App\Domain\Exception\ExchangeRateUnavailableException;
use App\Domain\Exception\InvalidInputException;

interface CalculatePremiumHandlerInterface
{
    /**
     * @throws InvalidInputException            When the input breaks business rules
     * @throws ExchangeRateUnavailableException When the exchange rate cannot be obtained
     */
    public function handle(CalculatePremiumData $data): PremiumData;
}
