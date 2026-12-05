<?php

declare(strict_types=1);

namespace Studeo\Cms\Support;

use BackedEnum;

final class DtoValues
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function string(array $data, string $key, string $default = ''): string
    {
        $value = $data[$key] ?? null;

        if (is_string($value)) {
            return $value;
        }

        return is_scalar($value) ? (string) $value : $default;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function nullableString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        if ($value === null) {
            return null;
        }

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function int(array $data, string $key, int $default = 0): int
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function nullableInt(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function bool(array $data, string $key, bool $default = false): bool
    {
        $value = $data[$key] ?? null;

        return $value === null ? $default : (bool) $value;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function float(array $data, string $key, float $default = 0.0): float
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? (float) $value : $default;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public static function stringList(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, is_string(...)));
    }

    /**
     * @template T
     *
     * @param  array<string, mixed>  $data
     * @param  callable(array<string, mixed>): T  $mapper
     * @return list<T>
     */
    public static function mapList(array $data, string $key, callable $mapper): array
    {
        $raw = $data[$key] ?? null;

        if (! is_array($raw)) {
            return [];
        }

        /** @var list<array<string, mixed>> $items */
        $items = array_values(array_filter($raw, is_array(...)));

        return array_map($mapper, $items);
    }

    /**
     * @template TEnum of BackedEnum
     *
     * @param  array<string, mixed>  $data
     * @param  class-string<TEnum>  $enumClass
     * @param  TEnum  $default
     * @return TEnum
     */
    public static function enum(array $data, string $key, string $enumClass, BackedEnum $default): BackedEnum
    {
        $raw = $data[$key] ?? null;

        if ($raw instanceof $enumClass) {
            return $raw;
        }

        if (self::isEnumScalar($raw)) {
            return $enumClass::from($raw);
        }

        return $default;
    }

    /**
     * @phpstan-assert-if-true int|string $value
     */
    private static function isEnumScalar(mixed $value): bool
    {
        return is_string($value) || is_int($value);
    }
}
