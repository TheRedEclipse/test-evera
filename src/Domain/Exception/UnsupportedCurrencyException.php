<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class UnsupportedCurrencyException extends InvalidInputException
{
    public static function forCode(string $code): self
    {
        return new self(\sprintf('Currency "%s" is not supported.', $code));
    }

    public static function invalidCode(string $code): self
    {
        return new self(\sprintf('Currency code "%s" is invalid, expected 3 latin letters.', $code));
    }
}
