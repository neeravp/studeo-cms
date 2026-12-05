<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class RedirectUpdated
{
    public function __construct(
        public int $redirectId,
        public string $sourcePath,
        public string $targetUrl,
        public int $statusCode,
        public bool $isActive,
        public string $actorId,
    ) {}
}
