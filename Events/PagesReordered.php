<?php

declare(strict_types=1);

namespace Studeo\Cms\Events;

final readonly class PagesReordered
{
    /**
     * @param  list<int>  $pageIds
     */
    public function __construct(
        public ?int $parentId,
        public array $pageIds,
        public string $actorId,
    ) {}
}
