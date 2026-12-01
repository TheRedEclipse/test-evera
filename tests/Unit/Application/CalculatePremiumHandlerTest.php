<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\CalculatePremium\CalculatePremiumData;
use App\Application\CalculatePremium\CalculatePremiumHandler;
use App\Domain\Calculation\PremiumContext;
use App\Domain\Exception\InvalidTripPeriodException;
use App\Domain\Model\InsuranceSum;
use App\Domain\Model\PremiumCalculation;
use App\Domain\Service\PremiumCalculatorInterface;
use PHPUnit\Framework\TestCase;

final class CalculatePremiumHandlerTest extends TestCase
{
    public function testMapsInputToDomainContextAndResultToOutput(): void
    {
        $calculator = $this->createMock(PremiumCalculatorInterface::class);
        $calculator->expects(self::once())
            ->method('calculate')
            ->with(self::callback(static fn (PremiumContext $context): bool => 30000 === $context->insuranceSum->amount
                && 3 === $context->tripPeriod->days()
                && 'EUR' === $context->currency->code))
            ->willReturn(new PremiumCalculation(1.8, 144.0, 3, 0.6, 80.0, InsuranceSum::fromAmount(30000)));

        $result = (new CalculatePremiumHandler($calculator))
            ->handle(new CalculatePremiumData(30000, '2025-10-01', '2025-10-03', 'eur'));

        self::assertSame(1.8, $result->totalInCurrency);
        self::assertSame(144.0, $result->totalInRub);
        self::assertSame(3, $result->days);
        self::assertSame(0.6, $result->dailyRate);
        self::assertSame(80.0, $result->exchangeRate);
        self::assertSame(30000, $result->insuranceSum);
    }

    public function testDoesNotCalculateWhenInputIsInvalid(): void
    {
        $calculator = $this->createMock(PremiumCalculatorInterface::class);
        $calculator->expects(self::never())->method('calculate');

        $this->expectException(InvalidTripPeriodException::class);

        (new CalculatePremiumHandler($calculator))
            ->handle(new CalculatePremiumData(30000, '2025-10-05', '2025-10-03', 'EUR'));
    }
}
