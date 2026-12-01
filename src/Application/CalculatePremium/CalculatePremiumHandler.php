<?php

declare(strict_types=1);

namespace App\Application\CalculatePremium;

use App\Domain\Calculation\PremiumContext;
use App\Domain\Model\Currency;
use App\Domain\Model\InsuranceSum;
use App\Domain\Model\TripPeriod;
use App\Domain\Service\PremiumCalculatorInterface;

final readonly class CalculatePremiumHandler implements CalculatePremiumHandlerInterface
{
    public function __construct(
        private PremiumCalculatorInterface $calculator,
    ) {
    }

    public function handle(CalculatePremiumData $data): PremiumData
    {
        $calculation = $this->calculator->calculate(new PremiumContext(
            InsuranceSum::fromAmount($data->insuranceSum),
            TripPeriod::fromStrings($data->dateFrom, $data->dateTo),
            Currency::fromCode($data->currency),
        ));

        return new PremiumData(
            totalInCurrency: $calculation->totalInCurrency,
            totalInRub: $calculation->totalInRub,
            days: $calculation->days,
            dailyRate: $calculation->dailyRate,
            exchangeRate: $calculation->exchangeRate,
            insuranceSum: $calculation->insuranceSum->amount,
        );
    }
}
