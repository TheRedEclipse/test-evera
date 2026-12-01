<?php

declare(strict_types=1);

namespace App\Infrastructure\ExchangeRate;

use App\Domain\Exception\ExchangeRateUnavailableException;
use App\Domain\Model\Currency;
use App\Domain\Port\ExchangeRateProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Takes rates from the daily XML feed of the Central Bank of Russia.
 */
final readonly class CbrExchangeRateProvider implements ExchangeRateProviderInterface
{
    private const int TIMEOUT_SECONDS = 5;

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire(param: 'app.cbr.daily_url')]
        private string $dailyUrl,
    ) {
    }

    public function getRate(Currency $currency): float
    {
        try {
            $xml = $this->httpClient
                ->request('GET', $this->dailyUrl, ['timeout' => self::TIMEOUT_SECONDS])
                ->getContent();
        } catch (ExceptionInterface $e) {
            throw ExchangeRateUnavailableException::forCurrency($currency->code, $e);
        }

        return $this->extractRate($xml, $currency);
    }

    private function extractRate(string $xml, Currency $currency): float
    {
        $previousErrorMode = libxml_use_internal_errors(true);

        try {
            $document = simplexml_load_string($xml, options: \LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        if (false === $document) {
            throw ExchangeRateUnavailableException::forCurrency($currency->code);
        }

        $nodes = $document->xpath(\sprintf('//Valute[CharCode="%s"]', $currency->code));
        if (!$nodes) {
            throw ExchangeRateUnavailableException::forCurrency($currency->code);
        }

        // The feed uses a comma as the decimal separator
        $value = (float) str_replace(',', '.', (string) $nodes[0]->Value);
        $nominal = (int) $nodes[0]->Nominal;

        if ($value <= 0 || $nominal <= 0) {
            throw ExchangeRateUnavailableException::forCurrency($currency->code);
        }

        return round($value / $nominal, 4);
    }
}
