<?php

declare(strict_types=1);

namespace Oblio\Oblio\Transport;

use Override;
use Psr\Log\LoggerInterface;

/**
 * Logs every request instead of sending it. Personal data (client details,
 * e-mails, phones, IBANs, API keys) is redacted.
 */
class LogTransport extends NullTransport
{
    /** Keys redacted wherever they appear. */
    protected const array SENSITIVE_KEYS = [
        'email',
        'phone',
        'iban',
        'contact',
        'address',
        'api_key',
        'client_secret',
        'issuerId',
        'deputyIdentityCard',
    ];

    /** Keys whose whole value is redacted. */
    protected const array SENSITIVE_GROUPS = ['client'];

    public function __construct(protected LoggerInterface $logger)
    {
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
        $this->logger->info("[oblio] {$method} {$path}", self::redact($payload));

        return parent::send($method, $path, $payload, $asJson, $token);
    }

    #[Override]
    public function download(string $path, array $query, ?string $token): string
    {
        $this->logger->info("[oblio] GET {$path}", self::redact($query));

        return parent::download($path, $query, $token);
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    protected static function redact(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if (in_array($key, self::SENSITIVE_GROUPS, true) && is_array($value)) {
                $payload[$key] = array_map(fn (mixed $item): string => '[redacted]', $value);
            } elseif (in_array($key, self::SENSITIVE_KEYS, true)) {
                $payload[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $payload[$key] = self::redact($value);
            }
        }

        return $payload;
    }
}
