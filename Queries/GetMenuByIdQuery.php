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

final class GetMenuByIdQuery
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
    ) {}

    public function __invoke(int $menuId, string $actorId): ?CmsMenuData
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::MenuView, 'menu', $menuId);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to view this CMS menu.');
        }

        if (! Cms::areMenusEnabled()) {
            return null;
        }

        $menu = CmsMenu::query()->with('items')->find($menuId);

        return $menu === null ? null : CmsMenuData::fromModel($menu);
    }
}
