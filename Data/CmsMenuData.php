<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Models\CmsMenuItem;
use Studeo\Cms\Support\OutputData;

final readonly class CmsMenuData extends OutputData
{
    /**
     * @param  list<CmsMenuItemData>  $items
     */
    public function __construct(
        public int $id,
        public string $key,
        public string $name,
        public ?string $description,
        public ?int $maxRootItems,
        public int $maxDepth,
        public bool $isEnabled,
        public ?string $updatedAt,
        public array $items = [],
    ) {}

    /**
     * @param  list<CmsMenuItemData>|null  $items
     */
    public static function fromModel(CmsMenu $menu, ?array $items = null): self
    {
        $resolvedItems = $items ?? self::mapRelationItems($menu);

        return new self(
            id: $menu->id,
            key: $menu->key,
            name: $menu->name,
            description: $menu->description,
            maxRootItems: $menu->max_root_items,
            maxDepth: $menu->max_depth,
            isEnabled: $menu->is_enabled,
            updatedAt: $menu->updated_at?->toIso8601String(),
            items: $resolvedItems,
        );
    }

    /**
     * @return list<CmsMenuItemData>
     */
    private static function mapRelationItems(CmsMenu $menu): array
    {
        if (! $menu->relationLoaded('items')) {
            return [];
        }

        return array_values($menu->items->map(
            static fn (CmsMenuItem $item): CmsMenuItemData => CmsMenuItemData::fromModel($item),
        )->all());
    }
}
