<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class InvalidTripPeriodException extends InvalidInputException
{
    public static function invalidDate(string $value): self
    {
        return new self(\sprintf('Date "%s" is invalid, expected format is YYYY-mm-dd.', $value));
    }

    public static function startAfterEnd(): self
    {
        return new self('Start date must not be later than end date.');
    }
}
