<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Base class for errors caused by invalid user input.
 */
abstract class InvalidInputException extends \DomainException
{
}
