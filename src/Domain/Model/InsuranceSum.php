<?php

declare(strict_types=1);

namespace App\Domain\Model;

use App\Domain\Exception\UnsupportedInsuranceSumException;

final readonly class InsuranceSum
{
    private function __construct(
        public int $amount,
    ) {
    }

    /**
     * @throws UnsupportedInsuranceSumException When the amount is not positive
     */
    public static function fromAmount(int $amount): self
    {
        if ($amount <= 0) {
            throw UnsupportedInsuranceSumException::forAmount($amount);
        }

        return new self($amount);
    }
}
