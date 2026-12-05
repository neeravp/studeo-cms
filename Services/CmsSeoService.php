<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Studeo\Cms\Enums\CmsVisibility;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Support\Paths;
use Studeo\Seo\Data\BreadcrumbItemData;
use Studeo\Seo\Data\SeoMetaData;
use Studeo\Seo\Enums\RobotsDirective;
use Studeo\Seo\Services\CanonicalUrlNormalizer;
use Studeo\Seo\Services\JsonLdBuilder;
use Studeo\Seo\Services\JsonLdSerializer;
use Studeo\Seo\Services\SeoMetadataBuilder;

final class CmsSeoService
{
    public function __construct(
        private readonly SeoMetadataBuilder $metadata,
        private readonly JsonLdBuilder $jsonLd,
        private readonly JsonLdSerializer $serializer,
        private readonly CanonicalUrlNormalizer $urls,
    ) {}

    public function forPage(CmsPage $page, ?string $baseUrl = null, ?string $pathPrefix = null): SeoMetaData
    {
        $isPublic = $this->isPublicPage($page);
        $uriPath = Paths::toUriPath($page->path);
        $canonicalUrl = $this->urls->normalize($uriPath, [], $baseUrl, $pathPrefix);
        $title = $this->resolveTitle($page);
        $description = $page->seo_description ?? $page->subtitle;

        return $this->metadata->buildMeta(
            canonicalUrlOrPath: $uriPath,
            title: $title,
            description: $description,
            robots: $this->resolveRobots($page->seo_robots),
            siteName: $this->resolveSiteName(),
            imageUrl: $page->og_image_url,
            imageAlt: $page->og_image_alt ?? $title,
            publishedTime: $page->published_at,
            modifiedTime: $page->updated_at,
            jsonLd: $this->buildJsonLd($page, $title, $canonicalUrl, $description, $isPublic, $baseUrl, $pathPrefix),
            isPublic: $isPublic,
            baseUrl: $baseUrl,
            pathPrefix: $pathPrefix,
        );
    }

    public function serializeJsonLd(SeoMetaData $meta): ?string
    {
        return $this->serializer->encodeGraph($meta->jsonLd, $meta->isPublic);
    }

    public function canonicalUrlForPage(CmsPage $page, ?string $baseUrl = null, ?string $pathPrefix = null): string
    {
        return $this->urls->normalize(Paths::toUriPath($page->path), [], $baseUrl, $pathPrefix);
    }

    private function isPublicPage(CmsPage $page): bool
    {
        return $page->isLiveAt() && $page->visibility === CmsVisibility::Public;
    }

    private function resolveTitle(CmsPage $page): string
    {
        return $page->seo_title ?? $page->title;
    }

    private function resolveSiteName(): ?string
    {
        $siteName = config('cms.seo.site_name');

        return $this->isNonBlankString($siteName) ? trim($siteName) : null;
    }

    private function resolveRobots(?string $override): RobotsDirective
    {
        if ($this->isNonBlankString($override)) {
            return RobotsDirective::tryFrom(strtolower(trim((string) $override))) ?? $this->defaultRobots();
        }

        return $this->defaultRobots();
    }

    private function defaultRobots(): RobotsDirective
    {
        $default = config('cms.seo.default_robots', 'index, follow');

        if (! is_string($default)) {
            return RobotsDirective::IndexFollow;
        }

        return RobotsDirective::tryFrom(strtolower(trim($default))) ?? RobotsDirective::IndexFollow;
    }

    /**
     * @phpstan-assert-if-true non-empty-string $value
     */
    private function isNonBlankString(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }

    /**
     * @return list<array<string, mixed>|null>
     */
    private function buildJsonLd(
        CmsPage $page,
        string $title,
        string $canonicalUrl,
        ?string $description,
        bool $isPublic,
        ?string $baseUrl,
        ?string $pathPrefix,
    ): array {
        if (! $isPublic) {
            return [];
        }

        $siteName = $this->resolveSiteName();
        $siteUrl = $this->urls->normalize('/', [], $baseUrl, $pathPrefix);
        $webPage = $this->jsonLd->webPage(
            name: $title,
            url: $canonicalUrl,
            description: $description,
            siteName: $siteName,
            siteUrl: $siteUrl,
            datePublished: $page->published_at,
            dateModified: $page->updated_at,
            isPublic: true,
        );

        $breadcrumbs = $this->jsonLd->breadcrumbList($this->buildBreadcrumbs($page, $baseUrl, $pathPrefix), true);

        return [$webPage, $breadcrumbs];
    }

    /**
     * @return list<BreadcrumbItemData>
     */
    private function buildBreadcrumbs(CmsPage $page, ?string $baseUrl, ?string $pathPrefix): array
    {
        $chain = [];
        $current = $page;

        while ($current !== null) {
            array_unshift($chain, new BreadcrumbItemData(
                $current->title,
                $this->canonicalUrlForPage($current, $baseUrl, $pathPrefix),
            ));
            $current = $current->parent_id === null ? null : CmsPage::query()->find($current->parent_id);
        }

        return $chain;
    }
}
