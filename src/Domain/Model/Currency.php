<?php

declare(strict_types=1);

namespace App\Domain\Model;

use App\Domain\Exception\UnsupportedCurrencyException;

final readonly class Currency implements \Stringable
{
    private function __construct(
        public string $code,
    ) {
    }

    /**
     * @throws UnsupportedCurrencyException When the code is not 3 latin letters
     */
    public static function fromCode(string $code): self
    {
        $normalized = strtoupper(trim($code));

        if (1 !== preg_match('/^[A-Z]{3}$/', $normalized)) {
            throw UnsupportedCurrencyException::invalidCode($code);
        }

        return new self($normalized);
    }

    public function __toString(): string
    {
        return $this->code;
    }
}
