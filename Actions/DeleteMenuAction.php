<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\MenuDeleted;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Models\CmsMenuItem;
use Studeo\Cms\Services\MenuGuardService;
use Studeo\Cms\Services\StructureFreezeGuard;

final class DeleteMenuAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly MenuGuardService $guards = new MenuGuardService,
        private readonly StructureFreezeGuard $structureFreeze = new StructureFreezeGuard,
    ) {}

    public function __invoke(CmsMenu $menu, string $actorId): bool
    {
        $this->authorize($actorId, $menu);
        $this->guards->ensureMenusEnabled();
        $this->structureFreeze->ensureCanDeleteMenu();

        return DB::transaction(fn (): bool => $this->deleteWithinTransaction($menu, $actorId));
    }

    private function authorize(string $actorId, CmsMenu $menu): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::MenuDelete, 'menu', $menu->id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to delete CMS menus.');
        }
    }

    private function deleteWithinTransaction(CmsMenu $menu, string $actorId): bool
    {
        $locked = CmsMenu::query()->whereKey($menu->id)->lockForUpdate()->first();

        if ($locked === null) {
            return false;
        }

        $menuId = $locked->id;
        $key = $locked->key;

        $this->purgeMenuAndItems($locked);
        $this->dispatchDeletedEvent($menuId, $key, $actorId);

        return true;
    }

    private function purgeMenuAndItems(CmsMenu $locked): void
    {
        // Break self-referential parent links before deleting rows cleanly across MySQL and PostgreSQL.
        CmsMenuItem::query()->where('menu_id', $locked->id)->update(['parent_id' => null]);
        CmsMenuItem::query()->where('menu_id', $locked->id)->delete();
        $locked->delete();
    }

    private function dispatchDeletedEvent(int $menuId, string $key, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new MenuDeleted(
            menuId: $menuId,
            key: $key,
            actorId: $actorId,
        )));
    }
}
