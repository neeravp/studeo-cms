<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Enums\CmsVisibility;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Support\OutputData;

final readonly class CmsPageData extends OutputData
{
    public function __construct(
        public int $id,
        public ?int $parentId,
        public string $slug,
        public string $path,
        public bool $isHome,
        public string $title,
        public ?string $subtitle,
        public ?string $template,
        public ?string $blueprintKey,
        public CmsPageStatus $status,
        public CmsVisibility $visibility,
        public ?string $accessPolicyKey,
        public ?string $unauthorizedRedirect,
        public int $position,
        public bool $isInSitemap,
        public ?string $publishedAt,
        public ?string $unpublishedAt,
        public ?string $seoTitle,
        public ?string $seoDescription,
        public ?string $seoRobots,
        public ?string $ogImageUrl,
        public ?string $ogImageAlt,
        public ?string $updatedAt,
    ) {}

    public static function fromModel(CmsPage $page): self
    {
        return new self(
            id: $page->id,
            parentId: $page->parent_id,
            slug: $page->slug,
            path: $page->path,
            isHome: $page->is_home,
            title: $page->title,
            subtitle: $page->subtitle,
            template: $page->template,
            blueprintKey: $page->blueprint_key,
            status: $page->status,
            visibility: $page->visibility,
            accessPolicyKey: $page->access_policy_key,
            unauthorizedRedirect: $page->unauthorized_redirect,
            position: $page->position,
            isInSitemap: $page->is_in_sitemap,
            publishedAt: $page->published_at?->toIso8601String(),
            unpublishedAt: $page->unpublished_at?->toIso8601String(),
            seoTitle: $page->seo_title,
            seoDescription: $page->seo_description,
            seoRobots: $page->seo_robots,
            ogImageUrl: $page->og_image_url,
            ogImageAlt: $page->og_image_alt,
            updatedAt: $page->updated_at?->toIso8601String(),
        );
    }
}
