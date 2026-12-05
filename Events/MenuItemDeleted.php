<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class MenuItemDeleted
{
    public function __construct(
        public int $menuId,
        public int $menuItemId,
        public string $actorId,
    ) {}
}
