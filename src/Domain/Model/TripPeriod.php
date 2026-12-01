<?php

declare(strict_types=1);

namespace App\Domain\Model;

use App\Domain\Exception\InvalidTripPeriodException;

final readonly class TripPeriod
{
    private const string DATE_FORMAT = 'Y-m-d';

    private function __construct(
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
    ) {
    }

    /**
     * @param string $start Trip start date, YYYY-mm-dd
     * @param string $end   Trip end date, YYYY-mm-dd
     *
     * @throws InvalidTripPeriodException When a date is malformed or start is after end
     */
    public static function fromStrings(string $start, string $end): self
    {
        $startDate = self::parseDate($start);
        $endDate = self::parseDate($end);

        if ($startDate > $endDate) {
            throw InvalidTripPeriodException::startAfterEnd();
        }

        return new self($startDate, $endDate);
    }

    /**
     * Both the first and the last day are included.
     */
    public function days(): int
    {
        return (int) $this->start->diff($this->end)->days + 1;
    }

    private static function parseDate(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!'.self::DATE_FORMAT, $value, new \DateTimeZone('UTC'));

        // Reject overflowing dates like 2025-02-31
        if (false === $date || $date->format(self::DATE_FORMAT) !== $value) {
            throw InvalidTripPeriodException::invalidDate($value);
        }

        return $date;
    }
}
