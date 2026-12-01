<?php

declare(strict_types=1);

namespace App\Infrastructure\Insurance;

use App\Domain\Exception\UnsupportedInsuranceSumException;
use App\Domain\Model\InsuranceSum;
use App\Domain\Port\DailyRateProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Reads daily rates from the "app.insurance.daily_rates" parameter.
 */
final readonly class ConfigDailyRateProvider implements DailyRateProviderInterface
{
    /**
     * @param array<int, float> $rates Insurance sum => rate of one day
     */
    public function __construct(
        #[Autowire(param: 'app.insurance.daily_rates')]
        private array $rates,
    ) {
    }

    public function getRate(InsuranceSum $sum): float
    {
        if (!isset($this->rates[$sum->amount])) {
            throw UnsupportedInsuranceSumException::forAmount($sum->amount);
        }

        return (float) $this->rates[$sum->amount];
    }
}
