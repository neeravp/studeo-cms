<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class PagePublished
{
    public function __construct(
        public int $pageId,
        public string $path,
        public ?string $publishedAt,
        public string $actorId,
    ) {}
}
