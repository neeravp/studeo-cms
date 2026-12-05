<?php

declare(strict_types=1);

namespace Studeo\Cms\Queries;

use Carbon\CarbonInterface;
use Studeo\Cms\Contracts\CmsAccessEvaluator;
use Studeo\Cms\Data\CmsPageData;
use Studeo\Cms\Data\CmsRedirectData;
use Studeo\Cms\Data\ResolvedRouteData;
use Studeo\Cms\Enums\RouteResolutionStatus;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Models\CmsRedirect;
use Studeo\Cms\Services\CmsContentBridge;
use Studeo\Cms\Support\Paths;

final class ResolvePublicRouteQuery
{
    public function __construct(
        private readonly CmsAccessEvaluator $access,
        private readonly CmsContentBridge $contentBridge,
    ) {}

    public function __invoke(
        string $path,
        ?string $actorId = null,
        ?CarbonInterface $at = null,
        bool $recordRedirectHit = false,
    ): ResolvedRouteData {
        $normalized = $this->tryNormalizePath($path);

        if ($normalized === null) {
            return new ResolvedRouteData(RouteResolutionStatus::NotFound);
        }

        $page = CmsPage::query()->live($at)->where('path', $normalized)->first();

        if ($page !== null) {
            return $this->resolveMatchedPage($page, $actorId);
        }

        return $this->resolveRedirect($normalized, $recordRedirectHit);
    }

    private function tryNormalizePath(string $path): ?string
    {
        $trimmed = trim(trim($path), '/');
        $collapsed = preg_replace('/\/+/', '/', $trimmed) ?? $trimmed;

        return Paths::isSafePath($collapsed) ? $collapsed : null;
    }

    private function resolveMatchedPage(CmsPage $page, ?string $actorId): ResolvedRouteData
    {
        $pageData = CmsPageData::fromModel($page);

        if (! $this->access->canView($pageData, $actorId)) {
            return new ResolvedRouteData(
                status: RouteResolutionStatus::Unauthorized,
                page: $pageData,
                unauthorizedRedirect: $page->unauthorized_redirect,
            );
        }

        return new ResolvedRouteData(
            status: RouteResolutionStatus::Page,
            page: $pageData,
            document: $this->contentBridge->publishedPageView($page),
        );
    }

    private function resolveRedirect(string $normalized, bool $recordRedirectHit): ResolvedRouteData
    {
        $redirect = CmsRedirect::query()->active()->where('source_path', $normalized)->first();

        if ($redirect === null) {
            return new ResolvedRouteData(RouteResolutionStatus::NotFound);
        }

        if ($recordRedirectHit) {
            $redirect->forceFill(['hits' => $redirect->hits + 1, 'last_hit_at' => now()])->save();
        }

        return new ResolvedRouteData(
            status: RouteResolutionStatus::Redirect,
            redirect: CmsRedirectData::fromModel($redirect),
        );
    }
}
