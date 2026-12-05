<?php

declare(strict_types=1);

namespace Studeo\Cms\Queries;

use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CmsFragmentData;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsFragment;

final class ListFragmentsQuery
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
    ) {}

    /**
     * @return list<CmsFragmentData>
     */
    public function __invoke(string $actorId): array
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::FragmentView, 'fragment');

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to list CMS fragments.');
        }

        return array_values(CmsFragment::query()
            ->orderBy('key')
            ->get()
            ->map(static fn (CmsFragment $fragment): CmsFragmentData => CmsFragmentData::fromModel($fragment))
            ->all());
    }
}
