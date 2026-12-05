<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class FragmentUpdated
{
    public function __construct(
        public int $fragmentId,
        public string $key,
        public bool $isEnabled,
        public string $actorId,
    ) {}
}
