<?php

declare(strict_types=1);

namespace Studeo\Cms\Queries;

use Carbon\CarbonInterface;
use Studeo\Cms\Cms;
use Studeo\Cms\Data\ResolvedMenuData;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Services\MenuTreeResolver;

final class GetMenuByKeyQuery
{
    public function __construct(
        private readonly MenuTreeResolver $resolver,
    ) {}

    public function __invoke(
        string $key,
        ?string $actorId = null,
        ?CarbonInterface $at = null,
        bool $onlyEnabled = true,
    ): ?ResolvedMenuData {
        if (! Cms::areMenusEnabled()) {
            return null;
        }

        $query = CmsMenu::query()->where('key', strtolower(trim($key)));

        if ($onlyEnabled) {
            $query->enabled();
        }

        $menu = $query->first();

        return $menu === null ? null : $this->resolver->resolve($menu, $actorId, $at);
    }
}
