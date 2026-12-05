<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Studeo\Cms\Exceptions\InvalidMenuException;
use Studeo\Cms\Models\CmsMenuItem;

final class MenuOrderingService
{
    public function nextPosition(int $menuId, ?int $parentId): int
    {
        return count($this->siblingQuery($menuId, $parentId)->lockForUpdate()->get(['id'])->all());
    }

    /**
     * @param  list<int>  $itemIds
     */
    public function reorderSiblings(int $menuId, ?int $parentId, array $itemIds): bool
    {
        $siblings = $this->siblingQuery($menuId, $parentId)->lockForUpdate()->get();
        $expectedIds = $this->extractIds($siblings);

        $this->assertMatchingSet($expectedIds, $itemIds);

        if ($this->isAlreadyOrdered($siblings, $expectedIds, $itemIds)) {
            return false;
        }

        $this->applyOrder($siblings, $itemIds);

        return true;
    }

    public function compactSiblings(int $menuId, ?int $parentId): void
    {
        $siblings = $this->siblingQuery($menuId, $parentId)->lockForUpdate()->get();

        foreach ($siblings->values() as $position => $sibling) {
            $this->updatePositionIfDifferent($sibling, $position);
        }
    }

    /**
     * @return Builder<CmsMenuItem>
     */
    private function siblingQuery(int $menuId, ?int $parentId): Builder
    {
        $query = CmsMenuItem::query()
            ->where('menu_id', $menuId)
            ->orderBy('position')
            ->orderBy('id');

        if ($parentId === null) {
            return $query->whereNull('parent_id');
        }

        return $query->where('parent_id', $parentId);
    }

    /**
     * @param  Collection<int, CmsMenuItem>  $siblings
     * @return list<int>
     */
    private function extractIds(Collection $siblings): array
    {
        return array_values($siblings->map(static fn (CmsMenuItem $item): int => $item->id)->all());
    }

    /**
     * @param  list<int>  $expectedIds
     * @param  list<int>  $incomingIds
     */
    private function assertMatchingSet(array $expectedIds, array $incomingIds): void
    {
        if (count(array_unique($incomingIds)) !== count($incomingIds)) {
            throw InvalidMenuException::invalidOrder('Duplicate menu item identifiers are not allowed.');
        }

        $sortedExpected = $expectedIds;
        $sortedIncoming = $incomingIds;
        sort($sortedExpected);
        sort($sortedIncoming);

        if ($sortedExpected !== $sortedIncoming) {
            throw InvalidMenuException::invalidOrder('Menu item list must contain the exact siblings of the target parent.');
        }
    }

    /**
     * @param  Collection<int, CmsMenuItem>  $siblings
     * @param  list<int>  $expectedIds
     * @param  list<int>  $incomingIds
     */
    private function isAlreadyOrdered(Collection $siblings, array $expectedIds, array $incomingIds): bool
    {
        return $expectedIds === $incomingIds && $this->hasContiguousPositions($siblings);
    }

    /**
     * @param  Collection<int, CmsMenuItem>  $siblings
     */
    private function hasContiguousPositions(Collection $siblings): bool
    {
        return $siblings->values()->every(
            static fn (CmsMenuItem $sibling, int $index): bool => $sibling->position === $index,
        );
    }

    /**
     * @param  Collection<int, CmsMenuItem>  $siblings
     * @param  list<int>  $itemIds
     */
    private function applyOrder(Collection $siblings, array $itemIds): void
    {
        $indexed = $siblings->keyBy('id');

        foreach ($itemIds as $position => $itemId) {
            $this->assignOrderPosition($indexed, $itemId, $position);
        }
    }

    /**
     * @param  Collection<int|string, CmsMenuItem>  $indexed
     */
    private function assignOrderPosition(Collection $indexed, int $itemId, int $position): void
    {
        $item = $indexed->get($itemId);

        if ($item !== null) {
            $this->updatePositionIfDifferent($item, $position);
        }
    }

    private function updatePositionIfDifferent(CmsMenuItem $item, int $position): void
    {
        if ($item->position !== $position) {
            $item->forceFill(['position' => $position])->save();
        }
    }
}
