<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Enums\CmsVisibility;

final readonly class PageCreated
{
    public function __construct(
        public int $pageId,
        public string $slug,
        public string $path,
        public bool $isHome,
        public CmsPageStatus $status,
        public CmsVisibility $visibility,
        public string $actorId,
    ) {}
}
