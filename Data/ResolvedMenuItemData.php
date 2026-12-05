<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Enums\MenuTarget;
use Studeo\Cms\Support\OutputData;

final readonly class ResolvedMenuItemData extends OutputData
{
    /**
     * @param  list<ResolvedMenuItemData>  $children
     */
    public function __construct(
        public int $id,
        public string $label,
        public string $href,
        public MenuTarget $target,
        public ?string $icon,
        public ?int $pageId,
        public array $children = [],
    ) {}
}
