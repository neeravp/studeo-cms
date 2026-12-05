<?php

declare(strict_types=1);

namespace Studeo\Cms\Support;

use InvalidArgumentException;

final class Paths
{
    public const int MAX_SLUG_LENGTH = 120;

    public const int MAX_PATH_LENGTH = 512;

    public const int MAX_KEY_LENGTH = 120;

    public static function normalize(string $path): string
    {
        $trimmed = trim($path);
        $withoutSlashes = trim($trimmed, '/');
        $collapsed = preg_replace('/\/+/', '/', $withoutSlashes) ?? $withoutSlashes;

        if (! self::isSafePath($collapsed)) {
            throw new InvalidArgumentException("Invalid CMS path [{$path}].");
        }

        return $collapsed;
    }

    public static function isSafePath(string $normalized): bool
    {
        if ($normalized === '') {
            return true;
        }

        return strlen($normalized) <= self::MAX_PATH_LENGTH
            && ! str_contains($normalized, '\\')
            && ! str_contains($normalized, '?')
            && ! str_contains($normalized, '#')
            && preg_match('/[\x00-\x1F\x7F\s]/', $normalized) !== 1
            && ! self::hasDotSegments($normalized);
    }

    public static function isValidSlug(string $slug): bool
    {
        return $slug !== ''
            && strlen($slug) <= self::MAX_SLUG_LENGTH
            && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug) === 1;
    }

    public static function isValidKey(string $key): bool
    {
        return $key !== ''
            && strlen($key) <= self::MAX_KEY_LENGTH
            && preg_match('/\A[a-z0-9]+(?:[-_.][a-z0-9]+)*\z/', $key) === 1;
    }

    public static function toUriPath(string $normalizedPath): string
    {
        $clean = self::normalize($normalizedPath);

        return $clean === '' ? '/' : '/'.$clean;
    }

    private static function hasDotSegments(string $normalized): bool
    {
        foreach (explode('/', $normalized) as $segment) {
            if ($segment === '.' || $segment === '..' || $segment === '') {
                return true;
            }
        }

        return false;
    }
}
