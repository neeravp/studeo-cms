<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Enums\MenuTarget;
use Studeo\Cms\Support\InputData;

final readonly class CreateMenuItemInput extends InputData
{
    protected function __construct(
        public int $menu_id,
        public string $label,
        public ?int $parent_id = null,
        public ?int $page_id = null,
        public ?string $url = null,
        public MenuTarget $target = MenuTarget::Self,
        public ?string $icon = null,
        public bool $is_visible = true,
        public ?int $position = null,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromValidated(array $payload): self
    {
        return new self(
            menu_id: is_numeric($payload['menu_id'] ?? null) ? (int) $payload['menu_id'] : 0,
            label: trim((string) ($payload['label'] ?? '')),
            parent_id: self::nullableInt($payload['parent_id'] ?? null),
            page_id: self::nullableInt($payload['page_id'] ?? null),
            url: self::nullableTrimmed($payload['url'] ?? null),
            target: self::resolveTarget($payload['target'] ?? MenuTarget::Self),
            icon: self::nullableTrimmed($payload['icon'] ?? null),
            is_visible: (bool) ($payload['is_visible'] ?? true),
            position: self::nullableInt($payload['position'] ?? null),
        );
    }

    private static function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private static function nullableTrimmed(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function resolveTarget(mixed $value): MenuTarget
    {
        if ($value instanceof MenuTarget) {
            return $value;
        }

        return is_string($value) ? MenuTarget::from($value) : MenuTarget::Self;
    }
}
