<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Exceptions\CmsAuthorizationException;

final class CmsAuthorizationService
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function ensureAllowed(
        string $actorId,
        CmsAbility $ability,
        ?string $resourceType = null,
        int|string|null $resourceId = null,
        array $attributes = [],
    ): void {
        $context = new CmsAuthorizationContext($actorId, $ability, $resourceType, $resourceId, $attributes);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied("You are not authorized for [{$ability->value}].");
        }
    }
}
