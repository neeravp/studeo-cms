<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Illuminate\Database\Eloquent\Collection;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Exceptions\DuplicatePathException;
use Studeo\Cms\Exceptions\InvalidHierarchyException;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Support\Paths;

final class PagePathResolver
{
    public function resolvePath(?int $parentId, string $slug, bool $isHome, ?int $selfId = null): string
    {
        if ($isHome) {
            $this->ensureHomeHasNoParent($parentId);

            return '';
        }

        if ($parentId === null) {
            return Paths::normalize($slug);
        }

        $parent = $this->requireParent($parentId, $selfId);
        $prefix = $parent->path === '' ? '' : $parent->path.'/';

        return Paths::normalize($prefix.$slug);
    }

    public function ensurePathAvailable(string $path, ?int $ignorePageId = null): void
    {
        $query = CmsPage::query()->where('path', $path);

        if ($ignorePageId !== null) {
            $query->where('id', '!=', $ignorePageId);
        }

        if ($query->lockForUpdate()->exists()) {
            throw DuplicatePathException::forPagePath($path);
        }
    }

    public function ensureSingleHomeAvailable(?int $ignorePageId = null): void
    {
        $query = CmsPage::query()->where('is_home', true);

        if ($ignorePageId !== null) {
            $query->where('id', '!=', $ignorePageId);
        }

        if ($query->lockForUpdate()->exists()) {
            throw DuplicatePathException::forHomePage();
        }
    }

    public function syncDescendantPaths(CmsPage $parent): void
    {
        /** @var Collection<int, CmsPage> $children */
        $children = CmsPage::query()->where('parent_id', $parent->id)->lockForUpdate()->get();

        foreach ($children as $child) {
            $this->updateDescendantBranch($parent, $child);
        }
    }

    private function ensureHomeHasNoParent(?int $parentId): void
    {
        if ($parentId !== null) {
            throw InvalidHierarchyException::homeCannotHaveParent();
        }
    }

    private function requireParent(int $parentId, ?int $selfId): CmsPage
    {
        if ($this->isSelfParent($parentId, $selfId)) {
            throw InvalidHierarchyException::cycle((int) $selfId, $parentId);
        }

        $parent = CmsPage::query()->whereKey($parentId)->lockForUpdate()->first();

        if ($parent === null) {
            throw CmsNotFoundException::parentPage($parentId);
        }

        $this->guardAncestors($parent, $selfId, $parentId);

        return $parent;
    }

    private function guardAncestors(CmsPage $ancestor, ?int $selfId, int $requestedParentId): void
    {
        if ($selfId !== null) {
            $this->ensureNoAncestorCycle($ancestor, $selfId, $requestedParentId);
        }
    }

    private function isSelfParent(int $parentId, ?int $selfId): bool
    {
        return $selfId !== null && $parentId === $selfId;
    }

    private function ensureNoAncestorCycle(CmsPage $ancestor, int $selfId, int $requestedParentId): void
    {
        $visited = [$selfId => true];
        $current = $ancestor;

        while ($current !== null) {
            $visited = $this->recordVisitedOrFail($visited, $current->id, $selfId, $requestedParentId);
            $current = $current->parent_id === null ? null : CmsPage::query()->find($current->parent_id);
        }
    }

    /**
     * @param  array<int, true>  $visited
     * @return array<int, true>
     */
    private function recordVisitedOrFail(array $visited, int $ancestorId, int $selfId, int $requestedParentId): array
    {
        if (isset($visited[$ancestorId])) {
            throw InvalidHierarchyException::cycle($selfId, $requestedParentId);
        }

        $visited[$ancestorId] = true;

        return $visited;
    }

    private function updateDescendantBranch(CmsPage $parent, CmsPage $child): void
    {
        $prefix = $parent->path === '' ? '' : $parent->path.'/';
        $newPath = Paths::normalize($prefix.$child->slug);
        $this->ensurePathAvailable($newPath, $child->id);

        if ($child->path !== $newPath) {
            $child->forceFill(['path' => $newPath])->save();
        }

        $this->syncDescendantPaths($child);
    }
}
