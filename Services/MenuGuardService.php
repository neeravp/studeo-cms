<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Studeo\Cms\Cms;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Exceptions\DuplicateKeyException;
use Studeo\Cms\Exceptions\InvalidMenuException;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Models\CmsMenuItem;
use Studeo\Cms\Models\CmsPage;

final class MenuGuardService
{
    public function __construct(
        private readonly MenuHierarchyInspector $hierarchy = new MenuHierarchyInspector,
    ) {}

    public function ensureMenusEnabled(): void
    {
        if (! Cms::areMenusEnabled()) {
            throw InvalidMenuException::menusDisabled();
        }
    }

    public function ensureUniqueKey(string $key, ?int $ignoreMenuId = null): void
    {
        $query = CmsMenu::query()->where('key', $key);

        if ($ignoreMenuId !== null) {
            $query->where('id', '!=', $ignoreMenuId);
        }

        if ($query->lockForUpdate()->exists()) {
            throw DuplicateKeyException::forMenuKey($key);
        }
    }

    public function ensureMenuBoundsHoldOnUpdate(CmsMenu $menu, ?int $maxRootItems, int $maxDepth): void
    {
        $this->hierarchy->assertBoundsHold($menu, $maxRootItems, $maxDepth);
    }

    public function ensureValidPlacement(CmsMenu $menu, ?int $parentId, ?int $selfItemId = null): void
    {
        if ($parentId === null) {
            $this->ensureRootCapacity($menu, $selfItemId);

            return;
        }

        if ($this->isSelfParent($parentId, $selfItemId)) {
            throw InvalidMenuException::cycle((int) $selfItemId, $parentId);
        }

        $parent = $this->lockParentInMenu($menu, $parentId);
        $this->hierarchy->assertDepthAndAcyclicPlacement($menu, $parent->id, $selfItemId);
    }

    public function ensurePageExists(?int $pageId): void
    {
        if ($pageId === null) {
            return;
        }

        if (! CmsPage::query()->whereKey($pageId)->exists()) {
            throw CmsNotFoundException::page($pageId);
        }
    }

    private function ensureRootCapacity(CmsMenu $menu, ?int $ignoreItemId): void
    {
        if ($menu->max_root_items === null) {
            return;
        }

        if ($this->countExistingRoots($menu->id, $ignoreItemId) >= $menu->max_root_items) {
            throw InvalidMenuException::maxRootItemsExceeded($menu->key, $menu->max_root_items);
        }
    }

    private function countExistingRoots(int $menuId, ?int $ignoreItemId): int
    {
        $query = CmsMenuItem::query()->where('menu_id', $menuId)->whereNull('parent_id');

        if ($ignoreItemId !== null) {
            $query->where('id', '!=', $ignoreItemId);
        }

        return count($query->lockForUpdate()->get(['id'])->all());
    }

    private function lockParentInMenu(CmsMenu $menu, int $parentId): CmsMenuItem
    {
        $parent = CmsMenuItem::query()->whereKey($parentId)->lockForUpdate()->first();

        if ($parent === null) {
            throw CmsNotFoundException::menuItem($parentId);
        }

        if ($parent->menu_id !== $menu->id) {
            throw InvalidMenuException::crossMenuParent($parentId, $menu->id);
        }

        return $parent;
    }

    private function isSelfParent(int $parentId, ?int $selfItemId): bool
    {
        return $selfItemId !== null && $parentId === $selfItemId;
    }
}
