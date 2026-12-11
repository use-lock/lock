<?php
declare(strict_types=1);

namespace App\Auth\Support;

use Illuminate\Validation\ValidationException;

/**
 * Free-form JSON a user or an administrator keeps on the account. A patch
 * follows RFC 7396: objects merge key by key, `null` removes a key, and any
 * other value replaces what was there.
 */
final class UserProperties
{
    public const int MAX_BYTES = 16384;

    /**
     * @param  array<string, mixed>|null  $current
     * @param  array<array-key, mixed>  $patch
     * @return array<string, mixed>
     */
    public static function merge(?array $current, array $patch): array
    {
        self::ensureObject($patch);

        return self::checked(self::mergeObject($current ?? [], $patch));
    }

    /**
     * @param  array<array-key, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function replace(array $properties): array
    {
        self::ensureObject($properties);

        return self::checked(self::withoutNulls($properties));
    }

    /**
     * @param  array<array-key, mixed>  $target
     * @param  array<array-key, mixed>  $patch
     * @return array<array-key, mixed>
     */
    private static function mergeObject(array $target, array $patch): array
    {
        foreach ($patch as $key => $value) {
            if ($value === null) {
                unset($target[$key]);
            } elseif (is_array($value) && ! array_is_list($value)) {
                $existing = $target[$key] ?? null;
                $target[$key] = self::mergeObject(is_array($existing) && ! array_is_list($existing) ? $existing : [], $value);
            } else {
                $target[$key] = $value;
            }
        }

        return $target;
    }

    /**
     * @param  array<array-key, mixed>  $properties
     * @return array<array-key, mixed>
     */
    private static function withoutNulls(array $properties): array
    {
        return self::mergeObject([], $properties);
    }

    /** @param array<array-key, mixed> $properties */
    private static function ensureObject(array $properties): void
    {
        if ($properties !== [] && array_is_list($properties)) {
            throw ValidationException::withMessages(['properties' => [__('validation.array', ['attribute' => 'properties'])]]);
        }
    }

    /**
     * @param  array<array-key, mixed>  $properties
     * @return array<string, mixed>
     */
    private static function checked(array $properties): array
    {
        if (strlen((string) json_encode($properties)) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['properties' => [__('validation.max.string', ['attribute' => 'properties', 'max' => self::MAX_BYTES])]]);
        }

        /** @var array<string, mixed> $properties */
        return $properties;
    }
}
