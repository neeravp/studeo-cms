<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class MenuItemCreated
{
    public function __construct(
        public int $menuId,
        public int $menuItemId,
        public ?int $parentId,
        public string $actorId,
    ) {}
}
