<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Exception\ExchangeRateUnavailableException;
use App\Domain\Model\Currency;
use App\Domain\Port\ExchangeRateProviderInterface;

/**
 * In-memory replacement for the Central Bank in functional tests.
 */
final class FakeExchangeRateProvider implements ExchangeRateProviderInterface
{
    /** @var array<string, float> */
    public array $rates = ['EUR' => 80.0, 'USD' => 75.5];

    public bool $unavailable = false;

    public function getRate(Currency $currency): float
    {
        if ($this->unavailable || !isset($this->rates[$currency->code])) {
            throw ExchangeRateUnavailableException::forCurrency($currency->code);
        }

        return $this->rates[$currency->code];
    }
}
