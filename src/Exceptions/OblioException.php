<?php

declare(strict_types=1);

namespace Oblio\Oblio\Exceptions;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

class OblioException extends RuntimeException implements OblioThrowable
{
    public function __construct(
        public readonly int $status,
        public readonly string $statusMessage,
        public readonly ?Response $response = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($statusMessage, $status, $previous);
    }

    /**
     * Build an exception from a failed HTTP response or an error envelope.
     */
    public static function fromResponse(Response $response): self
    {
        $message = $response->json('statusMessage');
        $status = $response->json('status');

        $status = $response->failed() || ! is_numeric($status) ? $response->status() : (int) $status;

        return new self(
            status: $status,
            statusMessage: is_string($message) && $message !== ''
                ? $message
                : 'Oblio API request failed with status '.$status.'.',
            response: $response,
        );
    }

    public static function fromConnectionException(ConnectionException $exception): self
    {
        return new self(
            status: 0,
            statusMessage: 'Could not connect to the Oblio API: '.$exception->getMessage(),
            previous: $exception,
        );
    }

    public function isRateLimited(): bool
    {
        return $this->status === 429;
    }

    public function isUnauthorized(): bool
    {
        return $this->status === 401;
    }

    public function isConnectionError(): bool
    {
        return $this->status === 0;
    }
}
