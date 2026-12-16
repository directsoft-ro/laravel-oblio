<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Requests;

use BackedEnum;
use Illuminate\Contracts\Support\Arrayable;
use Override;

/**
 * Base for immutable request DTOs. Property names match the Oblio field
 * names; null properties are left out of the payload.
 *
 * @implements Arrayable<string, mixed>
 */
abstract readonly class RequestData implements Arrayable
{
    /**
     * Properties sent under a different name (property => Oblio field).
     *
     * @var array<string, string>
     */
    protected const array RENAME = [];

    /**
     * A copy with the given properties changed, e.g. $invoice->with(dueDate: '2026-12-31').
     */
    public function with(mixed ...$changes): static
    {
        /** @phpstan-ignore new.static */
        return new static(...[...get_object_vars($this), ...$changes]);
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(): array
    {
        $result = [];

        foreach (get_object_vars($this) as $key => $value) {
            if ($value === null) {
                continue;
            }

            $result[static::RENAME[$key] ?? $key] = self::normalize($value);
        }

        return $result;
    }

    protected static function normalize(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof Arrayable => $value->toArray(),
            is_bool($value) => (int) $value,
            is_array($value) => array_map(self::normalize(...), $value),
            default => $value,
        };
    }
}
