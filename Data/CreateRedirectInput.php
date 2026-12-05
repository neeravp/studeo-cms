<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Support\InputData;

final readonly class CreateRedirectInput extends InputData
{
    protected function __construct(
        public string $source_path,
        public string $target_url,
        public int $status_code = 301,
        public bool $is_active = true,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromValidated(array $payload): self
    {
        return new self(
            source_path: trim((string) ($payload['source_path'] ?? '')),
            target_url: trim((string) ($payload['target_url'] ?? '')),
            status_code: is_numeric($payload['status_code'] ?? null) ? (int) $payload['status_code'] : 301,
            is_active: (bool) ($payload['is_active'] ?? true),
        );
    }
}
