<?php

declare(strict_types=1);

namespace App\Domain\Port;

use App\Domain\Exception\ExchangeRateUnavailableException;
use App\Domain\Model\Currency;

interface ExchangeRateProviderInterface
{
    /**
     * @return float Price of one currency unit in rubles for today
     *
     * @throws ExchangeRateUnavailableException When the rate cannot be obtained
     */
    public function getRate(Currency $currency): float;
}
