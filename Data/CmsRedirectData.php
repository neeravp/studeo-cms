<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Models\CmsRedirect;
use Studeo\Cms\Support\OutputData;

final readonly class CmsRedirectData extends OutputData
{
    public function __construct(
        public int $id,
        public string $sourcePath,
        public string $targetUrl,
        public int $statusCode,
        public bool $isActive,
        public int $hits,
        public ?string $lastHitAt,
    ) {}

    public static function fromModel(CmsRedirect $redirect): self
    {
        return new self(
            id: $redirect->id,
            sourcePath: $redirect->source_path,
            targetUrl: $redirect->target_url,
            statusCode: $redirect->status_code,
            isActive: $redirect->is_active,
            hits: $redirect->hits,
            lastHitAt: $redirect->last_hit_at?->toIso8601String(),
        );
    }
}
