<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Support\InputData;

final readonly class ReorderPagesInput extends InputData
{
    /**
     * @param  list<int>  $page_ids
     */
    protected function __construct(
        public ?int $parent_id = null,
        public array $page_ids = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromValidated(array $payload): self
    {
        return new self(
            parent_id: self::nullableInt($payload['parent_id'] ?? null),
            page_ids: self::intList($payload['page_ids'] ?? null),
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
