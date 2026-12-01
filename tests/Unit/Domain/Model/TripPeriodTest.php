<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Model;

use App\Domain\Exception\InvalidTripPeriodException;
use App\Domain\Model\TripPeriod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TripPeriodTest extends TestCase
{
    #[DataProvider('daysProvider')]
    public function testCountsBothBoundaryDays(string $start, string $end, int $expectedDays): void
    {
        self::assertSame($expectedDays, TripPeriod::fromStrings($start, $end)->days());
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function daysProvider(): iterable
    {
        yield 'one day trip' => ['2025-10-01', '2025-10-01', 1];
        yield 'three days' => ['2025-10-01', '2025-10-03', 3];
        yield 'across month boundary' => ['2025-01-30', '2025-02-02', 4];
        yield 'leap year february' => ['2024-02-28', '2024-03-01', 3];
    }

    public function testRejectsStartAfterEnd(): void
    {
        $this->expectException(InvalidTripPeriodException::class);

        TripPeriod::fromStrings('2025-10-04', '2025-10-03');
    }

    #[DataProvider('invalidDateProvider')]
    public function testRejectsMalformedDate(string $value): void
    {
        $this->expectException(InvalidTripPeriodException::class);

        TripPeriod::fromStrings($value, '2025-10-03');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidDateProvider(): iterable
    {
        yield 'wrong order' => ['01-10-2025'];
        yield 'slashes' => ['2025/10/01'];
        yield 'not a date' => ['tomorrow'];
        yield 'empty' => [''];
        yield 'day overflow' => ['2025-02-31'];
        yield 'no leading zeros' => ['2025-1-1'];
    }
}
