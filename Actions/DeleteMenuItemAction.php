<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\MenuItemDeleted;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\InvalidMenuException;
use Studeo\Cms\Models\CmsMenuItem;
use Studeo\Cms\Services\MenuGuardService;
use Studeo\Cms\Services\MenuOrderingService;

final class DeleteMenuItemAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly MenuGuardService $guards = new MenuGuardService,
        private readonly MenuOrderingService $ordering = new MenuOrderingService,
    ) {}

    public function __invoke(CmsMenuItem $item, string $actorId): bool
    {
        $this->authorize($actorId, $item);
        $this->guards->ensureMenusEnabled();

        return DB::transaction(fn (): bool => $this->deleteWithinTransaction($item, $actorId));
    }

    private function authorize(string $actorId, CmsMenuItem $item): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::MenuUpdate, 'menu', $item->menu_id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to delete CMS menu items.');
        }
    }

    private function deleteWithinTransaction(CmsMenuItem $item, string $actorId): bool
    {
        $locked = CmsMenuItem::query()->whereKey($item->id)->lockForUpdate()->first();

        if ($locked === null) {
            return false;
        }

        if ($this->hasChildren($locked->id)) {
            throw InvalidMenuException::hasChildren($locked->id);
        }

        $this->removeAndDispatch($locked, $actorId);

        return true;
    }

    private function hasChildren(int $itemId): bool
    {
        return CmsMenuItem::query()->where('parent_id', $itemId)->lockForUpdate()->exists();
    }

    private function removeAndDispatch(CmsMenuItem $locked, string $actorId): void
    {
        $menuId = $locked->menu_id;
        $itemId = $locked->id;
        $parentId = $locked->parent_id;

        $locked->delete();
        $this->ordering->compactSiblings($menuId, $parentId);

        DB::afterCommit(fn () => $this->events->dispatch(new MenuItemDeleted(
            menuId: $menuId,
            menuItemId: $itemId,
            actorId: $actorId,
        )));
    }
}
