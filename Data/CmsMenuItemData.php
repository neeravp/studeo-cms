<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Enums\MenuTarget;
use Studeo\Cms\Models\CmsMenuItem;
use Studeo\Cms\Support\OutputData;

final readonly class CmsMenuItemData extends OutputData
{
    public function __construct(
        public int $id,
        public int $menuId,
        public ?int $parentId,
        public int $position,
        public string $label,
        public ?int $pageId,
        public ?string $url,
        public MenuTarget $target,
        public ?string $icon,
        public bool $isVisible,
        public ?string $updatedAt,
    ) {}

    public static function fromModel(CmsMenuItem $item): self
    {
        return new self(
            id: $item->id,
            menuId: $item->menu_id,
            parentId: $item->parent_id,
            position: $item->position,
            label: $item->label,
            pageId: $item->page_id,
            url: $item->url,
            target: $item->target,
            icon: $item->icon,
            isVisible: $item->is_visible,
            updatedAt: $item->updated_at?->toIso8601String(),
        );
    }
}
