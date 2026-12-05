<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Enums\CmsVisibility;

final readonly class PageUpdated
{
    public function __construct(
        public int $pageId,
        public string $previousPath,
        public string $path,
        public CmsPageStatus $status,
        public CmsVisibility $visibility,
        public string $actorId,
    ) {}
}
