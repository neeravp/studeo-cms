<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Support\OutputData;

final readonly class ResolvedMenuData extends OutputData
{
    /**
     * @param  list<ResolvedMenuItemData>  $items
     */
    public function __construct(
        public CmsMenuData $menu,
        public array $items = [],
    ) {}
}
