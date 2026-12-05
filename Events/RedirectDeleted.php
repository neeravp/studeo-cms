<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class RedirectDeleted
{
    public function __construct(
        public int $redirectId,
        public string $sourcePath,
        public string $actorId,
    ) {}
}
