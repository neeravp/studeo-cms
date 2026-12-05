<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Models\CmsFragment;
use Studeo\Cms\Support\OutputData;

final readonly class CmsFragmentData extends OutputData
{
    public function __construct(
        public int $id,
        public string $key,
        public string $name,
        public ?string $description,
        public ?string $blueprintKey,
        public bool $isEnabled,
        public ?string $updatedAt,
    ) {}

    public static function fromModel(CmsFragment $fragment): self
    {
        return new self(
            id: $fragment->id,
            key: $fragment->key,
            name: $fragment->name,
            description: $fragment->description,
            blueprintKey: $fragment->blueprint_key,
            isEnabled: $fragment->is_enabled,
            updatedAt: $fragment->updated_at?->toIso8601String(),
        );
    }
}
