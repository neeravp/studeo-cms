<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Enums\MenuTarget;
use Studeo\Cms\Support\InputData;

final readonly class UpdateMenuItemInput extends InputData
{
    /**
     * @param  list<string>  $providedFields
     */
    protected function __construct(
        public ?string $label = null,
        public ?int $parent_id = null,
        public ?int $page_id = null,
        public ?string $url = null,
        public ?MenuTarget $target = null,
        public ?string $icon = null,
        public ?bool $is_visible = null,
        public ?int $position = null,
        protected array $providedFields = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromValidated(array $payload): self
    {
        return new self(
            label: self::nullableTrimmed($payload['label'] ?? null),
            parent_id: self::nullableInt($payload['parent_id'] ?? null),
            page_id: self::nullableInt($payload['page_id'] ?? null),
            url: self::nullableTrimmed($payload['url'] ?? null),
            target: self::resolveTarget($payload['target'] ?? null),
            icon: self::nullableTrimmed($payload['icon'] ?? null),
            is_visible: self::nullableBool($payload['is_visible'] ?? null),
            position: self::nullableInt($payload['position'] ?? null),
            providedFields: array_values(array_map(strval(...), array_keys($payload))),
        );
    }

    public function has(string $field): bool
    {
        return in_array($field, $this->providedFields, true);
    }

    private static function nullableTrimmed(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private static function nullableBool(mixed $value): ?bool
    {
        return $value === null ? null : (bool) $value;
    }

    private static function resolveTarget(mixed $value): ?MenuTarget
    {
        if ($value instanceof MenuTarget) {
            return $value;
        }

        return is_string($value) ? MenuTarget::from($value) : null;
    }
}
