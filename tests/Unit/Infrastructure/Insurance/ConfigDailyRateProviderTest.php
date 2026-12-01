<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Insurance;

use App\Domain\Exception\UnsupportedInsuranceSumException;
use App\Domain\Model\InsuranceSum;
use App\Infrastructure\Insurance\ConfigDailyRateProvider;
use PHPUnit\Framework\TestCase;

final class ConfigDailyRateProviderTest extends TestCase
{
    public function testReturnsRateForConfiguredSum(): void
    {
        $provider = new ConfigDailyRateProvider([30000 => 0.6, 50000 => 0.8]);

        self::assertSame(0.6, $provider->getRate(InsuranceSum::fromAmount(30000)));
        self::assertSame(0.8, $provider->getRate(InsuranceSum::fromAmount(50000)));
    }

    public function testRejectsSumWithoutRate(): void
    {
        $provider = new ConfigDailyRateProvider([30000 => 0.6]);

        $this->expectException(UnsupportedInsuranceSumException::class);

        $provider->getRate(InsuranceSum::fromAmount(40000));
    }
}
