<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class MenuDeleted
{
    public function __construct(
        public int $menuId,
        public string $key,
        public string $actorId,
    ) {}
}
