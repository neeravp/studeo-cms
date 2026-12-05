<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Support\InputData;

final readonly class UpdateRedirectInput extends InputData
{
    /**
     * @param  list<string>  $providedFields
     */
    protected function __construct(
        public ?string $source_path = null,
        public ?string $target_url = null,
        public ?int $status_code = null,
        public ?bool $is_active = null,
        protected array $providedFields = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromValidated(array $payload): self
    {
        return new self(
            source_path: self::nullableTrimmed($payload['source_path'] ?? null),
            target_url: self::nullableTrimmed($payload['target_url'] ?? null),
            status_code: self::nullableInt($payload['status_code'] ?? null),
            is_active: self::nullableBool($payload['is_active'] ?? null),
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
}
