<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class ExchangeRateUnavailableException extends \RuntimeException
{
    public static function forCurrency(string $code, ?\Throwable $previous = null): self
    {
        return new self(\sprintf('Exchange rate for "%s" is unavailable.', $code), 0, $previous);
    }
}
