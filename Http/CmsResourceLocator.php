<?php

declare(strict_types=1);

namespace Studeo\Cms\Http;

use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Models\CmsFragment;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Models\CmsMenuItem;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Models\CmsRedirect;

final class CmsResourceLocator
{
    public function page(int $pageId): CmsPage
    {
        $page = CmsPage::query()->whereKey($pageId)->first();

        if ($page === null) {
            throw CmsNotFoundException::page($pageId);
        }

        return $page;
    }

    public function fragment(int $fragmentId): CmsFragment
    {
        $fragment = CmsFragment::query()->whereKey($fragmentId)->first();

        if ($fragment === null) {
            throw CmsNotFoundException::fragment($fragmentId);
        }

        return $fragment;
    }

    public function redirect(int $redirectId): CmsRedirect
    {
        $redirect = CmsRedirect::query()->whereKey($redirectId)->first();

        if ($redirect === null) {
            throw CmsNotFoundException::redirect($redirectId);
        }

        return $redirect;
    }

    public function menu(int $menuId): CmsMenu
    {
        $menu = CmsMenu::query()->whereKey($menuId)->first();

        if ($menu === null) {
            throw CmsNotFoundException::menu($menuId);
        }

        return $menu;
    }

    public function menuItem(int $itemId): CmsMenuItem
    {
        $item = CmsMenuItem::query()->whereKey($itemId)->first();

        if ($item === null) {
            throw CmsNotFoundException::menuItem($itemId);
        }

        return $item;
    }
}
