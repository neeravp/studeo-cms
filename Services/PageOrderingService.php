<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Studeo\Cms\Exceptions\InvalidHierarchyException;
use Studeo\Cms\Models\CmsPage;

final class PageOrderingService
{
    public function nextPosition(?int $parentId): int
    {
        return count($this->siblingQuery($parentId)->lockForUpdate()->get(['id'])->all());
    }

    /**
     * @param  list<int>  $pageIds
     */
    public function reorderSiblings(?int $parentId, array $pageIds): bool
    {
        $siblings = $this->siblingQuery($parentId)->lockForUpdate()->get();
        $expectedIds = $this->extractIds($siblings);

        $this->assertMatchingSet($expectedIds, $pageIds);

        if ($this->isAlreadyOrdered($siblings, $expectedIds, $pageIds)) {
            return false;
        }

        $this->applyOrder($siblings, $pageIds);

        return true;
    }

    public function compactSiblings(?int $parentId): void
    {
        $siblings = $this->siblingQuery($parentId)->lockForUpdate()->get();

        foreach ($siblings->values() as $position => $sibling) {
            $this->updatePositionIfDifferent($sibling, $position);
        }
    }

    /**
     * @return Builder<CmsPage>
     */
    private function siblingQuery(?int $parentId): Builder
    {
        $query = CmsPage::query()->orderBy('position')->orderBy('id');

        if ($parentId === null) {
            return $query->whereNull('parent_id');
        }

        return $query->where('parent_id', $parentId);
    }

    /**
     * @param  Collection<int, CmsPage>  $siblings
     * @return list<int>
     */
    private function extractIds(Collection $siblings): array
    {
        return array_values($siblings->map(static fn (CmsPage $page): int => $page->id)->all());
    }

    /**
     * @param  list<int>  $expectedIds
     * @param  list<int>  $incomingIds
     */
    private function assertMatchingSet(array $expectedIds, array $incomingIds): void
    {
        if (count(array_unique($incomingIds)) !== count($incomingIds)) {
            throw InvalidHierarchyException::invalidSiblingOrder('Duplicate page identifiers are not allowed.');
        }

        $sortedExpected = $expectedIds;
        $sortedIncoming = $incomingIds;
        sort($sortedExpected);
        sort($sortedIncoming);

        if ($sortedExpected !== $sortedIncoming) {
            throw InvalidHierarchyException::invalidSiblingOrder('Page list must contain the exact siblings of the target parent.');
        }
    }

    /**
     * @param  Collection<int, CmsPage>  $siblings
     * @param  list<int>  $expectedIds
     * @param  list<int>  $incomingIds
     */
    private function isAlreadyOrdered(Collection $siblings, array $expectedIds, array $incomingIds): bool
    {
        return $expectedIds === $incomingIds && $this->hasContiguousPositions($siblings);
    }

    /**
     * @param  Collection<int, CmsPage>  $siblings
     */
    private function hasContiguousPositions(Collection $siblings): bool
    {
        return $siblings->values()->every(
            static fn (CmsPage $sibling, int $index): bool => $sibling->position === $index,
        );
    }

    /**
     * @param  Collection<int, CmsPage>  $siblings
     * @param  list<int>  $pageIds
     */
    private function applyOrder(Collection $siblings, array $pageIds): void
    {
        $indexed = $siblings->keyBy('id');

        foreach ($pageIds as $position => $pageId) {
            $this->assignOrderPosition($indexed, $pageId, $position);
        }
    }

    /**
     * @param  Collection<int|string, CmsPage>  $indexed
     */
    private function assignOrderPosition(Collection $indexed, int $pageId, int $position): void
    {
        $page = $indexed->get($pageId);

        if ($page !== null) {
            $this->updatePositionIfDifferent($page, $position);
        }
    }

    private function updatePositionIfDifferent(CmsPage $page, int $position): void
    {
        if ($page->position !== $position) {
            $page->forceFill(['position' => $position])->save();
        }
    }
}
