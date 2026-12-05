<?php

declare(strict_types=1);

namespace Studeo\Cms\Queries;

use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CmsPageData;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsPage;

final class GetPageByIdQuery
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
    ) {}

    public function __invoke(int $pageId, string $actorId): ?CmsPageData
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::PageView, 'page', $pageId);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to view CMS pages.');
        }

        $page = CmsPage::query()->find($pageId);

        return $page === null ? null : CmsPageData::fromModel($page);
    }
}
