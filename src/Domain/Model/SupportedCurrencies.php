<?php

declare(strict_types=1);

namespace App\Domain\Model;

use App\Domain\Exception\UnsupportedCurrencyException;

/**
 * Set of currencies the product can be sold in.
 */
final readonly class SupportedCurrencies
{
    /**
     * @param list<string> $codes
     */
    public function __construct(
        private array $codes,
    ) {
    }

    /**
     * @throws UnsupportedCurrencyException
     */
    public function assertSupported(Currency $currency): void
    {
        if (!\in_array($currency->code, $this->codes, true)) {
            throw UnsupportedCurrencyException::forCode($currency->code);
        }
    }
}
