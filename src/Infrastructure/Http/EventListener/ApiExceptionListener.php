<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\EventListener;

use App\Domain\Exception\ExchangeRateUnavailableException;
use App\Domain\Exception\InvalidInputException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Turns any exception into a JSON response like {"error": "..."}.
 *
 * Runs after the default logging listener (priority 0), so errors still get logged.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -64)]
final class ApiExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        [$status, $message] = match (true) {
            $exception instanceof HttpExceptionInterface => [
                $exception->getStatusCode(),
                $this->describeHttpException($exception),
            ],
            $exception instanceof InvalidInputException => [Response::HTTP_UNPROCESSABLE_ENTITY, $exception->getMessage()],
            $exception instanceof ExchangeRateUnavailableException => [Response::HTTP_BAD_GATEWAY, 'Exchange rate is temporarily unavailable.'],
            default => [Response::HTTP_INTERNAL_SERVER_ERROR, 'Internal server error.'],
        };

        // Default JsonResponse options escape quotes as \u0022, which makes messages hard to read
        $response = (new JsonResponse(status: $status))
            ->setEncodingOptions(\JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES)
            ->setData(['error' => $message]);

        $event->setResponse($response);
    }

    private function describeHttpException(HttpExceptionInterface $exception): string
    {
        if ($exception instanceof UnsupportedMediaTypeHttpException) {
            return 'Content-Type must be application/json.';
        }

        $previous = $exception->getPrevious();

        if (!$previous instanceof ValidationFailedException) {
            return $exception->getMessage();
        }

        $messages = [];
        foreach ($previous->getViolations() as $violation) {
            $messages[] = \sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
        }

        return implode(' ', $messages);
    }
}
