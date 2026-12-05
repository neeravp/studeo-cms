<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Illuminate\Database\Eloquent\Collection;
use Studeo\Cms\Exceptions\InvalidMenuException;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Models\CmsMenuItem;

final class MenuHierarchyInspector
{
    public function assertBoundsHold(CmsMenu $menu, ?int $maxRootItems, int $maxDepth): void
    {
        $parentMap = $this->loadParentMap($menu->id);

        $this->assertRootCount($menu->key, $maxRootItems, $this->countRoots($parentMap));
        $this->assertDepthLimit($menu->key, $maxDepth, $parentMap);
    }

    public function assertDepthAndAcyclicPlacement(CmsMenu $menu, int $parentId, ?int $selfItemId): void
    {
        $parentMap = $this->loadParentMap($menu->id);
        $parentDepth = $this->depthOfItem($parentId, $parentMap, $selfItemId);
        $subtreeHeight = $selfItemId === null ? 0 : $this->subtreeHeight($selfItemId, $this->buildChildrenMap($parentMap));

        if ($parentDepth + 1 + $subtreeHeight > $menu->max_depth) {
            throw InvalidMenuException::maxDepthExceeded($menu->key, $menu->max_depth);
        }
    }

    /**
     * @return array<int, ?int>
     */
    private function loadParentMap(int $menuId): array
    {
        /** @var Collection<int, CmsMenuItem> $items */
        $items = CmsMenuItem::query()->where('menu_id', $menuId)->lockForUpdate()->get(['id', 'parent_id']);
        $map = [];

        foreach ($items as $item) {
            $map[$item->id] = $item->parent_id;
        }

        return $map;
    }

    /**
     * @param  array<int, ?int>  $parentMap
     * @return array<int, list<int>>
     */
    private function buildChildrenMap(array $parentMap): array
    {
        $children = [];

        foreach ($parentMap as $id => $parentId) {
            $children[$parentId ?? 0][] = $id;
        }

        return $children;
    }

    /**
     * @param  array<int, ?int>  $parentMap
     */
    private function depthOfItem(int $itemId, array $parentMap, ?int $forbiddenAncestorId): int
    {
        $depth = 0;
        $cursor = $itemId;

        while ($cursor !== null) {
            $depth++;
            $this->abortIfForbiddenAncestor($cursor, $itemId, $forbiddenAncestorId);
            $cursor = $parentMap[$cursor] ?? null;
        }

        return $depth;
    }

    private function abortIfForbiddenAncestor(int $cursor, int $requestedParentId, ?int $forbiddenAncestorId): void
    {
        if ($this->matchesForbiddenAncestor($cursor, $forbiddenAncestorId)) {
            throw InvalidMenuException::cycle((int) $forbiddenAncestorId, $requestedParentId);
        }
    }

    /**
     * @param  array<int, list<int>>  $childrenMap
     */
    private function subtreeHeight(int $rootId, array $childrenMap): int
    {
        $height = 0;

        foreach ($childrenMap[$rootId] ?? [] as $childId) {
            $height = max($height, 1 + $this->subtreeHeight($childId, $childrenMap));
        }

        return $height;
    }

    /**
     * @param  array<int, ?int>  $parentMap
     */
    private function countRoots(array $parentMap): int
    {
        return count(array_filter($parentMap, static fn (?int $parentId): bool => $parentId === null));
    }

    private function assertRootCount(string $menuKey, ?int $maxRootItems, int $rootCount): void
    {
        if ($this->exceedsCount($maxRootItems, $rootCount)) {
            throw InvalidMenuException::maxRootItemsExceeded($menuKey, (int) $maxRootItems);
        }
    }

    /**
     * @param  array<int, ?int>  $parentMap
     */
    private function assertDepthLimit(string $menuKey, int $maxDepth, array $parentMap): void
    {
        foreach (array_keys($parentMap) as $itemId) {
            $this->assertSingleItemDepth($menuKey, $maxDepth, $itemId, $parentMap);
        }
    }

    /**
     * @param  array<int, ?int>  $parentMap
     */
    private function assertSingleItemDepth(string $menuKey, int $maxDepth, int $itemId, array $parentMap): void
    {
        if ($this->depthOfItem($itemId, $parentMap, null) > $maxDepth) {
            throw InvalidMenuException::maxDepthExceeded($menuKey, $maxDepth);
        }
    }

    private function exceedsCount(?int $limit, int $actual): bool
    {
        return $limit !== null && $actual > $limit;
    }

    private function matchesForbiddenAncestor(int $cursor, ?int $forbiddenAncestorId): bool
    {
        return $forbiddenAncestorId !== null && $cursor === $forbiddenAncestorId;
    }
}
