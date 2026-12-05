<?php

declare(strict_types=1);

namespace Studeo\Cms\Support;

use InvalidArgumentException;

final class Tables
{
    /**
     * @var list<string>
     */
    public const array KEYS = [
        'pages',
        'fragments',
        'redirects',
        'menus',
        'menu_items',
        'timeline_blocks',
        'timeline_rows',
    ];

    public const int MAX_INDEX_NAME_LENGTH = 63;

    /**
     * @var list<string>
     */
    private const array ALLOWED_INDEX_TYPES = ['unique', 'index', 'foreign', 'check'];

    public static function name(string $key): string
    {
        self::assertKnownKey($key);

        return self::configuredPrefix().self::configuredSuffix($key);
    }

    /**
     * @param  list<string>  $columns
     */
    public static function indexName(string $key, array $columns, string $type): string
    {
        self::assertValidColumns($columns);
        self::assertAllowedIndexType($type);

        $raw = self::name($key).'_'.implode('_', $columns).'_'.$type;
        $normalized = str_replace(['-', '.'], '_', strtolower($raw));

        if (strlen($normalized) <= self::MAX_INDEX_NAME_LENGTH) {
            return $normalized;
        }

        return self::truncateWithHash($normalized);
    }

    private static function assertKnownKey(string $key): void
    {
        if (in_array($key, self::KEYS, true)) {
            return;
        }

        $known = implode(', ', self::KEYS);

        throw new InvalidArgumentException("Unknown table key [{$key}], available keys are: {$known}");
    }

    /**
     * @param  list<string>  $columns
     */
    private static function assertValidColumns(array $columns): void
    {
        if ($columns !== []) {
            return;
        }

        throw new InvalidArgumentException('Index name requires at least one column.');
    }

    private static function assertAllowedIndexType(string $type): void
    {
        if (in_array($type, self::ALLOWED_INDEX_TYPES, true)) {
            return;
        }

        $allowed = implode(', ', self::ALLOWED_INDEX_TYPES);

        throw new InvalidArgumentException("Unsupported index type [{$type}], available types are: {$allowed}");
    }

    private static function configuredPrefix(): string
    {
        $prefix = config('cms.table_prefix', 'cms_');

        if (! is_string($prefix)) {
            return 'cms_';
        }

        return $prefix;
    }

    private static function configuredSuffix(string $key): string
    {
        $suffix = config("cms.tables.{$key}", $key);

        if (! is_string($suffix)) {
            return $key;
        }

        if ($suffix === '') {
            return $key;
        }

        return $suffix;
    }

    private static function truncateWithHash(string $normalized): string
    {
        $hash = substr(sha1($normalized), 0, 8);
        $prefixLength = self::MAX_INDEX_NAME_LENGTH - strlen($hash) - 1;

        return substr($normalized, 0, $prefixLength).'_'.$hash;
    }
}
