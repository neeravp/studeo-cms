<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\ReorderMenuItemsInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\MenuItemsReordered;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Services\MenuGuardService;
use Studeo\Cms\Services\MenuOrderingService;

final class ReorderMenuItemsAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly MenuGuardService $guards = new MenuGuardService,
        private readonly MenuOrderingService $ordering = new MenuOrderingService,
    ) {}

    public function __invoke(ReorderMenuItemsInput $input, string $actorId): bool
    {
        $this->authorize($actorId, $input);
        $this->guards->ensureMenusEnabled();

        return DB::transaction(fn (): bool => $this->reorderWithinTransaction($input, $actorId));
    }

    private function authorize(string $actorId, ReorderMenuItemsInput $input): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::MenuUpdate, 'menu', $input->menu_id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to reorder CMS menu items.');
        }
    }

    private function reorderWithinTransaction(ReorderMenuItemsInput $input, string $actorId): bool
    {
        $menu = CmsMenu::query()->whereKey($input->menu_id)->lockForUpdate()->first();

        if ($menu === null) {
            throw CmsNotFoundException::menu($input->menu_id);
        }

        $changed = $this->ordering->reorderSiblings($menu->id, $input->parent_id, $input->item_ids);

        if ($changed) {
            $this->dispatchReorderedEvent($menu->id, $input->parent_id, $input->item_ids, $actorId);
        }

        return $changed;
    }

    /**
     * @param  list<int>  $itemIds
     */
    private function dispatchReorderedEvent(int $menuId, ?int $parentId, array $itemIds, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new MenuItemsReordered(
            menuId: $menuId,
            parentId: $parentId,
            itemIds: $itemIds,
            actorId: $actorId,
        )));
    }
}
