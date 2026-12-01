<?php

declare(strict_types=1);

namespace App\Infrastructure\ExchangeRate;

use App\Domain\Model\Currency;
use App\Domain\Port\ExchangeRateProviderInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Keeps rates in cache, so the Central Bank is not called on every request.
 */
#[AsAlias(ExchangeRateProviderInterface::class)]
final readonly class CachedExchangeRateProvider implements ExchangeRateProviderInterface
{
    private const int TTL_SECONDS = 3600;

    public function __construct(
        #[Autowire(service: CbrExchangeRateProvider::class)]
        private ExchangeRateProviderInterface $inner,
        private CacheInterface $cache,
        private ClockInterface $clock,
    ) {
    }

    public function getRate(Currency $currency): float
    {
        // The date is part of the key, so a rate never outlives its day
        $key = \sprintf('exchange_rate.%s.%s', $this->clock->now()->format('Y-m-d'), $currency->code);

        return $this->cache->get($key, function (ItemInterface $item) use ($currency): float {
            $item->expiresAfter(self::TTL_SECONDS);

            return $this->inner->getRate($currency);
        });
    }
}
