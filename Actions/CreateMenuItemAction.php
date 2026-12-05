<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreateMenuItemInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\MenuItemCreated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Models\CmsMenuItem;
use Studeo\Cms\Services\MenuGuardService;
use Studeo\Cms\Services\MenuOrderingService;
use Studeo\Cms\Services\MenuValidationService;

final class CreateMenuItemAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly MenuValidationService $validator,
        private readonly MenuGuardService $guards = new MenuGuardService,
        private readonly MenuOrderingService $ordering = new MenuOrderingService,
    ) {}

    public function __invoke(CreateMenuItemInput $input, string $actorId): CmsMenuItem
    {
        $this->authorize($actorId, $input);
        $this->guards->ensureMenusEnabled();
        $this->validator->validateCreateMenuItem($input);

        return DB::transaction(fn (): CmsMenuItem => $this->createWithinTransaction($input, $actorId));
    }

    private function authorize(string $actorId, CreateMenuItemInput $input): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::MenuUpdate, 'menu', $input->menu_id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to add items to CMS menus.');
        }
    }

    private function createWithinTransaction(CreateMenuItemInput $input, string $actorId): CmsMenuItem
    {
        $menu = $this->lockMenu($input->menu_id);

        $this->guards->ensureValidPlacement($menu, $input->parent_id);
        $this->guards->ensurePageExists($input->page_id);

        $position = $input->position ?? $this->ordering->nextPosition($menu->id, $input->parent_id);
        $item = $this->persistItem($input, $position);

        $this->dispatchCreatedEvent($item, $actorId);

        return $item;
    }

    private function lockMenu(int $menuId): CmsMenu
    {
        $menu = CmsMenu::query()->whereKey($menuId)->lockForUpdate()->first();

        if ($menu === null) {
            throw CmsNotFoundException::menu($menuId);
        }

        return $menu;
    }

    private function persistItem(CreateMenuItemInput $input, int $position): CmsMenuItem
    {
        return CmsMenuItem::query()->create([
            'menu_id' => $input->menu_id,
            'parent_id' => $input->parent_id,
            'position' => $position,
            'label' => $input->label,
            'page_id' => $input->page_id,
            'url' => $input->url,
            'target' => $input->target->value,
            'icon' => $input->icon,
            'is_visible' => $input->is_visible,
        ]);
    }

    private function dispatchCreatedEvent(CmsMenuItem $item, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new MenuItemCreated(
            menuId: $item->menu_id,
            menuItemId: $item->id,
            parentId: $item->parent_id,
            actorId: $actorId,
        )));
    }
}
