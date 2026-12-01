<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\FakeExchangeRateProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CalculatePremiumTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testCalculatesPremium(): void
    {
        $this->post(['insuranceSum' => 30000, 'dateFrom' => '2025-10-01', 'dateTo' => '2025-10-03', 'currency' => 'EUR']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame([
            'totalInCurrency' => 1.8,
            'totalInRub' => 144.0,
            'days' => 3,
            'dailyRate' => 0.6,
            'exchangeRate' => 80.0,
            'insuranceSum' => 30000,
        ], $this->responseData());
    }

    public function testCalculatesOneDayTripForAnotherSum(): void
    {
        $this->post(['insuranceSum' => 50000, 'dateFrom' => '2025-10-01', 'dateTo' => '2025-10-01', 'currency' => 'USD']);

        self::assertResponseStatusCodeSame(200);
        $data = $this->responseData();
        self::assertSame(1, $data['days']);
        self::assertSame(0.8, $data['totalInCurrency']);
        self::assertSame(60.4, $data['totalInRub']);
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('invalidInputProvider')]
    public function testRejectsInvalidInputWithClientError(array $payload, int $status): void
    {
        $this->post($payload);

        self::assertResponseStatusCodeSame($status);
        self::assertNotEmpty($this->responseData()['error']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, int}>
     */
    public static function invalidInputProvider(): iterable
    {
        $valid = ['insuranceSum' => 30000, 'dateFrom' => '2025-10-01', 'dateTo' => '2025-10-03', 'currency' => 'EUR'];

        yield 'unsupported insurance sum' => [[...$valid, 'insuranceSum' => 40000], 422];
        yield 'unsupported currency' => [[...$valid, 'currency' => 'GBP'], 422];
        yield 'start after end' => [[...$valid, 'dateFrom' => '2025-10-04'], 422];
        yield 'malformed date' => [[...$valid, 'dateFrom' => '01.10.2025'], 422];
        yield 'impossible date' => [[...$valid, 'dateTo' => '2025-02-31'], 422];
        yield 'currency code too long' => [[...$valid, 'currency' => 'EURO'], 422];
        yield 'sum is not a number' => [[...$valid, 'insuranceSum' => 'many'], 422];
        yield 'negative sum' => [[...$valid, 'insuranceSum' => -1], 422];
        yield 'missing field' => [['insuranceSum' => 30000], 422];
    }

    public function testRejectsBrokenJson(): void
    {
        $this->client->request('POST', '/api/v1/insurance/calculate', server: ['CONTENT_TYPE' => 'application/json'], content: '{oops');

        self::assertResponseStatusCodeSame(400);
        self::assertNotEmpty($this->responseData()['error']);
    }

    public function testRejectsNonJsonContentType(): void
    {
        $this->client->request('POST', '/api/v1/insurance/calculate', parameters: ['insuranceSum' => '30000']);

        self::assertResponseStatusCodeSame(415);
        self::assertSame('Content-Type must be application/json.', $this->responseData()['error']);
    }

    public function testReturnsServerErrorWhenExchangeRateIsUnavailable(): void
    {
        $exchangeRates = static::getContainer()->get(FakeExchangeRateProvider::class);
        self::assertInstanceOf(FakeExchangeRateProvider::class, $exchangeRates);
        $exchangeRates->unavailable = true;

        $this->post(['insuranceSum' => 30000, 'dateFrom' => '2025-10-01', 'dateTo' => '2025-10-03', 'currency' => 'EUR']);

        self::assertResponseStatusCodeSame(502);
        self::assertNotEmpty($this->responseData()['error']);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function post(array $payload): void
    {
        $this->client->request(
            'POST',
            '/api/v1/insurance/calculate',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, \JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function responseData(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
