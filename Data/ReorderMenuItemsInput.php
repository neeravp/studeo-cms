<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Support\InputData;

final readonly class ReorderMenuItemsInput extends InputData
{
    /**
     * @param  list<int>  $item_ids
     */
    protected function __construct(
        public int $menu_id,
        public ?int $parent_id = null,
        public array $item_ids = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromValidated(array $payload): self
    {
        return new self(
            menu_id: is_numeric($payload['menu_id'] ?? null) ? (int) $payload['menu_id'] : 0,
            parent_id: self::nullableInt($payload['parent_id'] ?? null),
            item_ids: self::intList($payload['item_ids'] ?? null),
        );
    }

    private static function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @return list<int>
     */
    private static function intList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_map(
            static fn (mixed $item): int => is_numeric($item) ? (int) $item : -1,
            $value,
        ));
    }
}
