<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

/**
 * An OAuth access token (POST /authorize/token).
 */
final readonly class AccessToken extends ResponseData
{
    /**
     * @param  array<array-key, mixed>  $raw
     */
    public function __construct(
        public string $access_token,
        public int $expires_in,
        public string $token_type,
        public string $scope,
        public int $request_time,
        public array $raw = [],
    ) {
        //
    }

    /**
     * A missing or invalid request_time is taken as now, so the token can still
     * be cached and renewed on time instead of counting as already expired.
     */
    public static function fromArray(array $data): static
    {
        $requestTime = Value::nullableInt($data, 'request_time');

        return new self(
            access_token: Value::string($data, 'access_token'),
            expires_in: Value::int($data, 'expires_in'),
            token_type: Value::string($data, 'token_type'),
            scope: Value::string($data, 'scope'),
            request_time: $requestTime !== null && $requestTime > 0 ? $requestTime : time(),
            raw: $data,
        );
    }

    /**
     * Unix timestamp when the token expires.
     */
    public function expiresAt(): int
    {
        return $this->request_time + $this->expires_in;
    }

    /**
     * Whether the token is expired, or will expire within $leeway seconds.
     */
    public function isExpired(int $leeway = 60, ?int $now = null): bool
    {
        return ($now ?? time()) + $leeway >= $this->expiresAt();
    }
}
