<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class FragmentDeleted
{
    public function __construct(
        public int $fragmentId,
        public string $key,
        public string $actorId,
    ) {}
}
