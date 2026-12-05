<?php

declare(strict_types=1);

namespace Studeo\Cms\Contracts;

use Studeo\Cms\Enums\CmsAbility;

final readonly class CmsAuthorizationContext
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public string $actorId,
        public CmsAbility $ability,
        public ?string $resourceType = null,
        public int|string|null $resourceId = null,
        public array $attributes = [],
    ) {}
}
