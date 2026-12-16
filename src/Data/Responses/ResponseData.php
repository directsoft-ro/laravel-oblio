<?php

declare(strict_types=1);

namespace Oblio\Oblio\Data\Responses;

use BackedEnum;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;
use Override;

/**
 * Base for immutable response DTOs. Every DTO keeps the original payload in
 * $raw, so fields Oblio returns but does not document stay accessible.
 *
 * @implements Arrayable<string, mixed>
 */
abstract readonly class ResponseData implements Arrayable
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    abstract public static function fromArray(array $data): static;

    /**
     * Map a list of payloads to DTOs. Anything that is not a list of arrays yields an empty collection.
     *
     * @return Collection<int, static>
     */
    public static function collect(mixed $items): Collection
    {
        if (! is_array($items) || ! array_is_list($items)) {
            return new Collection;
        }

        return (new Collection($items))
            ->filter(fn (mixed $item): bool => is_array($item))
            ->map(fn (array $item): static => static::fromArray($item))
            ->values();
    }

    /**
     * The typed properties, recursively converted. $raw is left out.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(): array
    {
        $result = [];

        foreach (get_object_vars($this) as $key => $value) {
            if ($key !== 'raw') {
                $result[$key] = self::normalize($value);
            }
        }

        return $result;
    }

    protected static function normalize(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof Arrayable => array_map(self::normalize(...), $value->toArray()),
            is_array($value) => array_map(self::normalize(...), $value),
            default => $value,
        };
    }
}
