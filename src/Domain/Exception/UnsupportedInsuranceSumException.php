<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class UnsupportedInsuranceSumException extends InvalidInputException
{
    public static function forAmount(int $amount): self
    {
        return new self(\sprintf('Insurance sum %d is not supported.', $amount));
    }
}
