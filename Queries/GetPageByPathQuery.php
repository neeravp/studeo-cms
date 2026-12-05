<?php

declare(strict_types=1);

namespace Studeo\Cms\Queries;

use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CmsPageData;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Support\Paths;

final class GetPageByPathQuery
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
    ) {}

    public function __invoke(string $path, string $actorId): ?CmsPageData
    {
        $normalized = Paths::normalize($path);
        $context = new CmsAuthorizationContext($actorId, CmsAbility::PageView, 'page', null, ['path' => $normalized]);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to view CMS pages.');
        }

        $page = CmsPage::query()->where('path', $normalized)->first();

        return $page === null ? null : CmsPageData::fromModel($page);
    }
}
