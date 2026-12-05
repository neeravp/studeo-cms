<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Support\InputData;

final readonly class CreateMenuInput extends InputData
{
    protected function __construct(
        public string $key,
        public string $name,
        public ?string $description = null,
        public ?int $max_root_items = null,
        public int $max_depth = 2,
        public bool $is_enabled = true,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromValidated(array $payload): self
    {
        return new self(
            key: strtolower(trim((string) ($payload['key'] ?? ''))),
            name: trim((string) ($payload['name'] ?? '')),
            description: self::nullableTrimmed($payload['description'] ?? null),
            max_root_items: self::nullableInt($payload['max_root_items'] ?? null),
            max_depth: is_numeric($payload['max_depth'] ?? null) ? (int) $payload['max_depth'] : 2,
            is_enabled: (bool) ($payload['is_enabled'] ?? true),
        );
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
}
