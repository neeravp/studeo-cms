<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class MenuItemsReordered
{
    /**
     * @param  list<int>  $itemIds
     */
    public function __construct(
        public int $menuId,
        public ?int $parentId,
        public array $itemIds,
        public string $actorId,
    ) {}
}
