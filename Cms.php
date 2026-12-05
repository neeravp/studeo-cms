<?php

declare(strict_types=1);

namespace Studeo\Cms;

use LogicException;

final class Cms
{
    private static bool $ignoreRoutes = false;

    private static bool $routesEvaluated = false;

    public static function ignoreRoutes(): void
    {
        if (self::$routesEvaluated) {
            throw new LogicException('CMS has already evaluated route registration; call Cms::ignoreRoutes() in the register method of a service provider.');
        }

        self::$ignoreRoutes = true;
    }

    public static function routesAreIgnored(): bool
    {
        return self::$ignoreRoutes;
    }

    public static function shouldRegisterRoutes(bool $configEnabled): bool
    {
        self::$routesEvaluated = true;

        return $configEnabled && ! self::$ignoreRoutes;
    }

    public static function isStructureFrozen(): bool
    {
        return (bool) config('cms.structure.frozen', false);
    }

    public static function areMenusEnabled(): bool
    {
        return (bool) config('cms.menus.enabled', true);
    }

    public static function flushState(): void
    {
        self::$ignoreRoutes = false;
        self::$routesEvaluated = false;
    }

    public static function pageMorphAlias(): string
    {
        $alias = config('cms.morph_aliases.page', 'cms_page');

        return self::isNonEmptyString($alias) ? $alias : 'cms_page';
    }

    public static function fragmentMorphAlias(): string
    {
        $alias = config('cms.morph_aliases.fragment', 'cms_fragment');

        return self::isNonEmptyString($alias) ? $alias : 'cms_fragment';
    }

    /**
     * @phpstan-assert-if-true non-empty-string $value
     */
    private static function isNonEmptyString(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
