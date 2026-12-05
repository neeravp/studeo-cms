<?php

declare(strict_types=1);

namespace Studeo\Cms\Queries;

use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CmsRedirectData;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsRedirect;

final class ListRedirectsQuery
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
    ) {}

    /**
     * @return list<CmsRedirectData>
     */
    public function __invoke(string $actorId): array
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::RedirectView, 'redirect');

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to list CMS redirects.');
        }

        return array_values(CmsRedirect::query()
            ->orderBy('source_path')
            ->get()
            ->map(static fn (CmsRedirect $redirect): CmsRedirectData => CmsRedirectData::fromModel($redirect))
            ->all());
    }
}
