<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\UpdateMenuItemInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\MenuItemUpdated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Models\CmsMenuItem;
use Studeo\Cms\Services\MenuGuardService;
use Studeo\Cms\Services\MenuOrderingService;
use Studeo\Cms\Services\MenuValidationService;

final class UpdateMenuItemAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly MenuValidationService $validator,
        private readonly MenuGuardService $guards = new MenuGuardService,
        private readonly MenuOrderingService $ordering = new MenuOrderingService,
    ) {}

    public function __invoke(CmsMenuItem $item, UpdateMenuItemInput $input, string $actorId): CmsMenuItem
    {
        $this->authorize($actorId, $item);
        $this->guards->ensureMenusEnabled();

        return DB::transaction(fn (): CmsMenuItem => $this->updateWithinTransaction($item, $input, $actorId));
    }

    private function authorize(string $actorId, CmsMenuItem $item): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::MenuUpdate, 'menu', $item->menu_id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to update CMS menu items.');
        }
    }

    private function updateWithinTransaction(CmsMenuItem $item, UpdateMenuItemInput $input, string $actorId): CmsMenuItem
    {
        $locked = $this->lockItem($item->id);
        $menu = $this->lockMenu($locked->menu_id);
        $previousParentId = $locked->parent_id;

        $this->applyItemUpdate($menu, $locked, $input);
        $this->compactOldParentIfMoved($menu->id, $previousParentId, $locked->parent_id);
        $this->dispatchUpdatedEvent($locked, $actorId);

        return $locked->fresh() ?? $locked;
    }

    private function applyItemUpdate(CmsMenu $menu, CmsMenuItem $locked, UpdateMenuItemInput $input): void
    {
        $effectivePageId = $input->has('page_id') ? $input->page_id : $locked->page_id;
        $effectiveUrl = $input->has('url') ? $input->url : $locked->url;
        $effectiveParentId = $input->has('parent_id') ? $input->parent_id : $locked->parent_id;

        $this->validateAndGuard($menu, $locked, $input, $effectiveParentId, $effectivePageId, $effectiveUrl);
        $locked->forceFill($this->buildAttributes($locked, $input, $menu->id, $effectiveParentId, $effectivePageId, $effectiveUrl))->save();
    }

    private function compactOldParentIfMoved(int $menuId, ?int $previousParentId, ?int $newParentId): void
    {
        if ($newParentId !== $previousParentId) {
            $this->ordering->compactSiblings($menuId, $previousParentId);
        }
    }

    private function validateAndGuard(
        CmsMenu $menu,
        CmsMenuItem $locked,
        UpdateMenuItemInput $input,
        ?int $parentId,
        ?int $pageId,
        ?string $url,
    ): void {
        $this->validator->validateUpdateMenuItem($input, $pageId, $url);
        $this->guards->ensureValidPlacement($menu, $parentId, $locked->id);
        $this->guards->ensurePageExists($pageId);
    }

    private function lockItem(int $itemId): CmsMenuItem
    {
        $locked = CmsMenuItem::query()->whereKey($itemId)->lockForUpdate()->first();

        if ($locked === null) {
            throw CmsNotFoundException::menuItem($itemId);
        }

        return $locked;
    }

    private function lockMenu(int $menuId): CmsMenu
    {
        $menu = CmsMenu::query()->whereKey($menuId)->lockForUpdate()->first();

        if ($menu === null) {
            throw CmsNotFoundException::menu($menuId);
        }

        return $menu;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAttributes(
        CmsMenuItem $locked,
        UpdateMenuItemInput $input,
        int $menuId,
        ?int $parentId,
        ?int $pageId,
        ?string $url,
    ): array {
        return [
            'parent_id' => $parentId,
            'position' => $this->resolvePosition($locked, $input, $menuId, $parentId),
            'label' => $input->has('label') ? (string) $input->label : $locked->label,
            'page_id' => $pageId,
            'url' => $url,
            'target' => $input->has('target') ? ($input->target ?? $locked->target)->value : $locked->target->value,
            'icon' => $input->has('icon') ? $input->icon : $locked->icon,
            'is_visible' => $input->has('is_visible') ? (bool) ($input->is_visible ?? $locked->is_visible) : $locked->is_visible,
        ];
    }

    private function resolvePosition(CmsMenuItem $locked, UpdateMenuItemInput $input, int $menuId, ?int $parentId): int
    {
        if ($input->has('position')) {
            return (int) ($input->position ?? $locked->position);
        }

        return $parentId !== $locked->parent_id ? $this->ordering->nextPosition($menuId, $parentId) : $locked->position;
    }

    private function dispatchUpdatedEvent(CmsMenuItem $item, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new MenuItemUpdated(
            menuId: $item->menu_id,
            menuItemId: $item->id,
            parentId: $item->parent_id,
            actorId: $actorId,
        )));
    }
}
