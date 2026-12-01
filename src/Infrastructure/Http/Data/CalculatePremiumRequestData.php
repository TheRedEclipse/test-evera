<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Data;

use App\Application\CalculatePremium\CalculatePremiumData;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * JSON body of POST /api/v1/insurance/calculate.
 */
final readonly class CalculatePremiumRequestData
{
    public function __construct(
        #[Assert\Positive]
        public int $insuranceSum,
        #[Assert\NotBlank]
        #[Assert\Date]
        public string $dateFrom,
        #[Assert\NotBlank]
        #[Assert\Date]
        public string $dateTo,
        #[Assert\Length(exactly: 3)]
        public string $currency,
    ) {
    }

    public function toApplicationData(): CalculatePremiumData
    {
        return new CalculatePremiumData($this->insuranceSum, $this->dateFrom, $this->dateTo, $this->currency);
    }
}
