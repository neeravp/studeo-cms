<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class MenuCreated
{
    public function __construct(
        public int $menuId,
        public string $key,
        public bool $isEnabled,
        public string $actorId,
    ) {}
}
