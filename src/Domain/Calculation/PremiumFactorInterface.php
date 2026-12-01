<?php

declare(strict_types=1);

namespace App\Domain\Calculation;

/**
 * One step of the premium formula.
 *
 * Add a new implementation to change the formula, the calculator picks it up.
 */
interface PremiumFactorInterface
{
    /**
     * @param float $amount Result of the previous steps
     *
     * @return float Amount after this step
     */
    public function apply(PremiumContext $context, float $amount): float;
}
