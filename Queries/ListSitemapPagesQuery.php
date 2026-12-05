<?php

declare(strict_types=1);

namespace Studeo\Cms\Queries;

use Carbon\CarbonInterface;
use Studeo\Cms\Data\SitemapEntryData;
use Studeo\Cms\Enums\CmsVisibility;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Services\CmsSeoService;

final class ListSitemapPagesQuery
{
    public function __construct(
        private readonly CmsSeoService $seo,
    ) {}

    /**
     * @return list<SitemapEntryData>
     */
    public function __invoke(
        ?string $baseUrl = null,
        ?string $pathPrefix = null,
        ?CarbonInterface $at = null,
    ): array {
        $pages = CmsPage::query()
            ->live($at)
            ->where('is_in_sitemap', true)
            ->where('visibility', CmsVisibility::Public->value)
            ->orderBy('path')
            ->get();

        return array_values($pages->map(
            fn (CmsPage $page): SitemapEntryData => new SitemapEntryData(
                path: $page->path,
                url: $this->seo->canonicalUrlForPage($page, $baseUrl, $pathPrefix),
                lastModified: $page->updated_at?->toIso8601String(),
            ),
        )->all());
    }
}
