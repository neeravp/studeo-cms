<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Support\InputData;

final readonly class CreateFragmentInput extends InputData
{
    protected function __construct(
        public string $key,
        public string $name,
        public ?string $description = null,
        public ?string $blueprint_key = null,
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
            blueprint_key: self::nullableTrimmed($payload['blueprint_key'] ?? null),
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
}
