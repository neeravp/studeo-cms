<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Studeo\Cms\Contracts\CmsAccessEvaluator;
use Studeo\Cms\Data\CmsMenuData;
use Studeo\Cms\Data\CmsPageData;
use Studeo\Cms\Data\ResolvedMenuData;
use Studeo\Cms\Data\ResolvedMenuItemData;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Models\CmsMenuItem;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Support\SafeUrls;

final class MenuTreeResolver
{
    public function __construct(
        private readonly CmsAccessEvaluator $access,
    ) {}

    public function resolve(CmsMenu $menu, ?string $actorId = null, ?CarbonInterface $at = null): ResolvedMenuData
    {
        /** @var Collection<int, CmsMenuItem> $visibleItems */
        $visibleItems = CmsMenuItem::query()
            ->where('menu_id', $menu->id)
            ->where('is_visible', true)
            ->with('page')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return new ResolvedMenuData(
            menu: CmsMenuData::fromModel($menu),
            items: $this->buildBranch($this->groupByParent($visibleItems), 0, $actorId, $at),
        );
    }

    /**
     * @param  Collection<int, CmsMenuItem>  $items
     * @return array<int, list<CmsMenuItem>>
     */
    private function groupByParent(Collection $items): array
    {
        $grouped = [];

        foreach ($items as $item) {
            $grouped[$item->parent_id ?? 0][] = $item;
        }

        return $grouped;
    }

    /**
     * @param  array<int, list<CmsMenuItem>>  $byParent
     * @return list<ResolvedMenuItemData>
     */
    private function buildBranch(array $byParent, int $parentKey, ?string $actorId, ?CarbonInterface $at): array
    {
        $mapped = array_map(
            fn (CmsMenuItem $item): ?ResolvedMenuItemData => $this->resolveItemNode($byParent, $item, $actorId, $at),
            $byParent[$parentKey] ?? [],
        );

        return array_values(array_filter(
            $mapped,
            static fn (?ResolvedMenuItemData $node): bool => $node !== null,
        ));
    }

    /**
     * @param  array<int, list<CmsMenuItem>>  $byParent
     */
    private function resolveItemNode(array $byParent, CmsMenuItem $item, ?string $actorId, ?CarbonInterface $at): ?ResolvedMenuItemData
    {
        $href = $this->resolveHref($item, $actorId, $at);

        if ($href === null) {
            return null;
        }

        return new ResolvedMenuItemData(
            id: $item->id,
            label: $item->label,
            href: $href,
            target: $item->target,
            icon: $item->icon,
            pageId: $item->page_id,
            children: $this->buildBranch($byParent, $item->id, $actorId, $at),
        );
    }

    private function resolveHref(CmsMenuItem $item, ?string $actorId, ?CarbonInterface $at): ?string
    {
        return $item->page_id === null
            ? $this->resolveSafeUrl($item->url)
            : $this->resolvePageHref($item->page, $actorId, $at);
    }

    private function resolvePageHref(?CmsPage $page, ?string $actorId, ?CarbonInterface $at): ?string
    {
        if ($this->isUnavailablePage($page, $at)) {
            return null;
        }

        if (! $this->access->canView(CmsPageData::fromModel($page), $actorId)) {
            return null;
        }

        return $page->is_home ? '/' : '/'.$page->path;
    }

    private function resolveSafeUrl(?string $url): ?string
    {
        return $this->isValidUrl($url) ? $url : null;
    }

    /**
     * @phpstan-assert-if-false CmsPage $page
     */
    private function isUnavailablePage(?CmsPage $page, ?CarbonInterface $at): bool
    {
        return $page === null || ! $page->isLiveAt($at);
    }

    /**
     * @phpstan-assert-if-true non-empty-string $url
     */
    private function isValidUrl(?string $url): bool
    {
        return $url !== null && $url !== '' && SafeUrls::isSafe($url);
    }
}
