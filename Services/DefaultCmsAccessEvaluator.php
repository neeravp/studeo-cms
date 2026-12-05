<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Studeo\Cms\Contracts\CmsAccessEvaluator;
use Studeo\Cms\Data\CmsPageData;
use Studeo\Cms\Enums\CmsVisibility;

final class DefaultCmsAccessEvaluator implements CmsAccessEvaluator
{
    public function canView(CmsPageData $page, ?string $actorId): bool
    {
        return match ($page->visibility) {
            CmsVisibility::Public => true,
            CmsVisibility::Authenticated => $this->hasActorId($actorId),
            CmsVisibility::Restricted => false,
        };
    }

    private function hasActorId(?string $actorId): bool
    {
        return $actorId !== null && trim($actorId) !== '';
    }
}
