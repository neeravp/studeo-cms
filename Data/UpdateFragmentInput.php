<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Support\InputData;

final readonly class UpdateFragmentInput extends InputData
{
    /**
     * @param  list<string>  $providedFields
     */
    protected function __construct(
        public ?string $key = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?string $blueprint_key = null,
        public ?bool $is_enabled = null,
        protected array $providedFields = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromValidated(array $payload): self
    {
        return new self(
            key: self::nullableLower($payload['key'] ?? null),
            name: self::nullableTrimmed($payload['name'] ?? null),
            description: self::nullableTrimmed($payload['description'] ?? null),
            blueprint_key: self::nullableTrimmed($payload['blueprint_key'] ?? null),
            is_enabled: self::nullableBool($payload['is_enabled'] ?? null),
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

    private static function nullableLower(mixed $value): ?string
    {
        $trimmed = self::nullableTrimmed($value);

        return $trimmed === null ? null : strtolower($trimmed);
    }

    private static function nullableBool(mixed $value): ?bool
    {
        return $value === null ? null : (bool) $value;
    }
}
