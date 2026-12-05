<?php

declare(strict_types=1);

namespace Studeo\Cms\Enums;

enum CmsAbility: string
{
    case PageView = 'cms.page.view';
    case PageCreate = 'cms.page.create';
    case PageUpdate = 'cms.page.update';
    case PagePublish = 'cms.page.publish';
    case PageDelete = 'cms.page.delete';
    case FragmentView = 'cms.fragment.view';
    case FragmentCreate = 'cms.fragment.create';
    case FragmentUpdate = 'cms.fragment.update';
    case FragmentDelete = 'cms.fragment.delete';
    case RedirectView = 'cms.redirect.view';
    case RedirectManage = 'cms.redirect.manage';
    case MenuView = 'cms.menu.view';
    case MenuCreate = 'cms.menu.create';
    case MenuUpdate = 'cms.menu.update';
    case MenuDelete = 'cms.menu.delete';
}
