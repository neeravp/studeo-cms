<?php

declare(strict_types=1);

namespace Studeo\Cms\Queries;

use Studeo\Cms\Cms;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CmsMenuData;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsMenu;

final class ListMenusQuery
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
    ) {}

    /**
     * @return list<CmsMenuData>
     */
    public function __invoke(string $actorId, bool $onlyEnabled = false): array
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::MenuView, 'menu');

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to list CMS menus.');
        }

        if (! Cms::areMenusEnabled()) {
            return [];
        }

        $query = CmsMenu::query()->with('items')->orderBy('id');

        if ($onlyEnabled) {
            $query->enabled();
        }

        return array_values($query->get()->map(
            static fn (CmsMenu $menu): CmsMenuData => CmsMenuData::fromModel($menu),
        )->all());
    }
}
