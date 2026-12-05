<?php

declare(strict_types=1);

namespace Studeo\Cms\Contracts;

use Studeo\Cms\Data\CmsPageData;

interface CmsAccessEvaluator
{
    public function canView(CmsPageData $page, ?string $actorId): bool;
}
