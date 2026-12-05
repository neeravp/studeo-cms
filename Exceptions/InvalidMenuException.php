<?php

declare(strict_types=1);

namespace Studeo\Cms\Exceptions;

final class InvalidMenuException extends CmsException
{
    public static function menusDisabled(): self
    {
        return new self('CMS menus are disabled by configuration (cms.menus.enabled).');
    }

    public static function maxRootItemsExceeded(string $menuKey, int $maxRootItems): self
    {
        return new self("CMS menu [{$menuKey}] allows at most [{$maxRootItems}] top-level items.");
    }

    public static function maxDepthExceeded(string $menuKey, int $maxDepth): self
    {
        return new self("CMS menu [{$menuKey}] allows a maximum nesting depth of [{$maxDepth}].");
    }

    public static function crossMenuParent(int $parentId, int $menuId): self
    {
        return new self("Parent menu item [{$parentId}] does not belong to menu [{$menuId}].");
    }

    public static function cycle(int $itemId, int $parentId): self
    {
        return new self("Setting parent [{$parentId}] on menu item [{$itemId}] would create a hierarchy cycle.");
    }

    public static function missingDestination(): self
    {
        return new self('Menu item requires either page_id or url.');
    }

    public static function ambiguousDestination(): self
    {
        return new self('Menu item cannot set both page_id and url.');
    }

    public static function unsafeUrl(string $url): self
    {
        return new self("Menu item URL [{$url}] is invalid or uses an unsafe scheme.");
    }

    public static function invalidOrder(string $reason): self
    {
        return new self("Invalid CMS menu item ordering: {$reason}");
    }

    public static function hasChildren(int $itemId): self
    {
        return new self("CMS menu item [{$itemId}] cannot be deleted while it still has child items.");
    }
}
