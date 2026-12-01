<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller;

use App\Application\CalculatePremium\CalculatePremiumHandlerInterface;
use App\Infrastructure\Http\Data\CalculatePremiumRequestData;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final readonly class CalculatePremiumController
{
    public function __construct(
        private CalculatePremiumHandlerInterface $handler,
    ) {
    }

    #[Route('/api/v1/insurance/calculate', name: 'api_insurance_calculate', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload(acceptFormat: 'json')] CalculatePremiumRequestData $request): JsonResponse
    {
        // Keep 144.0 as a float instead of 144
        return (new JsonResponse())
            ->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | \JSON_PRESERVE_ZERO_FRACTION)
            ->setData($this->handler->handle($request->toApplicationData()));
    }
}
