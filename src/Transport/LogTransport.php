<?php

declare(strict_types=1);

namespace Oblio\Oblio\Transport;

use Override;
use Psr\Log\LoggerInterface;

/**
 * Logs every request instead of sending it. The keys listed in
 * oblio.log.redact and oblio.log.redact_groups (by default personal data and
 * credentials) are redacted.
 */
class LogTransport extends NullTransport
{
    /**
     * @param  list<string>  $sensitiveKeys  Keys redacted wherever they appear.
     * @param  list<string>  $sensitiveGroups  Keys whose every inner value is redacted.
     */
    public function __construct(
        protected LoggerInterface $logger,
        protected array $sensitiveKeys = [],
        protected array $sensitiveGroups = [],
    ) {
        //
    }

    #[Override]
    public function authorize(array $credentials): array
    {
        $this->logger->info('[oblio] POST authorize/token');

        return parent::authorize($credentials);
    }

    #[Override]
    public function send(string $method, string $path, array $payload, bool $asJson, ?string $token): array
    {
        $this->logger->info("[oblio] {$method} {$path}", $this->redact($payload));

        return parent::send($method, $path, $payload, $asJson, $token);
    }

    #[Override]
    public function download(string $path, array $query, ?string $token): string
    {
        $this->logger->info("[oblio] GET {$path}", $this->redact($query));

        return parent::download($path, $query, $token);
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    protected function redact(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if (in_array($key, $this->sensitiveGroups, true) && is_array($value)) {
                $payload[$key] = array_map(fn (mixed $item): string => '[redacted]', $value);
            } elseif (in_array($key, $this->sensitiveKeys, true)) {
                $payload[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $payload[$key] = $this->redact($value);
            }
        }

        return $payload;
    }
}
