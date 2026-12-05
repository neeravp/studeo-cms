<?php

declare(strict_types=1);

namespace Studeo\Cms\Queries;

use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CmsPageData;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsPage;

final class ListPagesQuery
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
    ) {}

    /**
     * @return list<CmsPageData>
     */
    public function __invoke(string $actorId, ?CmsPageStatus $status = null): array
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::PageView, 'page');

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to list CMS pages.');
        }

        $query = CmsPage::query()->orderBy('position')->orderBy('id');

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        return array_values($query->get()->map(
            static fn (CmsPage $page): CmsPageData => CmsPageData::fromModel($page),
        )->all());
    }
}
