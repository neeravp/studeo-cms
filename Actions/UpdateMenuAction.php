<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\UpdateMenuInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\MenuUpdated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Services\MenuGuardService;
use Studeo\Cms\Services\MenuValidationService;
use Studeo\Cms\Services\StructureFreezeGuard;

final class UpdateMenuAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly MenuValidationService $validator,
        private readonly MenuGuardService $guards = new MenuGuardService,
        private readonly StructureFreezeGuard $structureFreeze = new StructureFreezeGuard,
    ) {}

    public function __invoke(CmsMenu $menu, UpdateMenuInput $input, string $actorId): CmsMenu
    {
        $this->authorize($actorId, $menu);
        $this->guards->ensureMenusEnabled();
        $this->validator->validateUpdateMenu($input);

        return DB::transaction(fn (): CmsMenu => $this->updateWithinTransaction($menu, $input, $actorId));
    }

    private function authorize(string $actorId, CmsMenu $menu): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::MenuUpdate, 'menu', $menu->id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to update CMS menus.');
        }
    }

    private function updateWithinTransaction(CmsMenu $menu, UpdateMenuInput $input, string $actorId): CmsMenu
    {
        $locked = $this->lockForUpdate($menu->id, $input);
        $this->persistUpdate($locked, $input);
        $this->dispatchUpdatedEvent($locked, $actorId);

        return $locked->fresh() ?? $locked;
    }

    private function persistUpdate(CmsMenu $locked, UpdateMenuInput $input): void
    {
        $key = $input->has('key') ? (string) $input->key : $locked->key;
        $maxRootItems = $input->has('max_root_items') ? $input->max_root_items : $locked->max_root_items;
        $maxDepth = $input->has('max_depth') ? (int) ($input->max_depth ?? $locked->max_depth) : $locked->max_depth;

        $this->guards->ensureUniqueKey($key, $locked->id);
        $this->guards->ensureMenuBoundsHoldOnUpdate($locked, $maxRootItems, $maxDepth);

        $locked->forceFill($this->buildAttributes($locked, $input, $key, $maxRootItems, $maxDepth))->save();
    }

    private function lockForUpdate(int $menuId, UpdateMenuInput $input): CmsMenu
    {
        $locked = CmsMenu::query()->whereKey($menuId)->lockForUpdate()->first();

        if ($locked === null) {
            throw CmsNotFoundException::menu($menuId);
        }

        $this->structureFreeze->ensureCanUpdateMenuStructure($locked, $input);

        return $locked;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAttributes(
        CmsMenu $locked,
        UpdateMenuInput $input,
        string $key,
        ?int $maxRootItems,
        int $maxDepth,
    ): array {
        return [
            'key' => $key,
            'name' => $input->has('name') ? (string) $input->name : $locked->name,
            'description' => $input->has('description') ? $input->description : $locked->description,
            'max_root_items' => $maxRootItems,
            'max_depth' => $maxDepth,
            'is_enabled' => $input->has('is_enabled') ? (bool) ($input->is_enabled ?? $locked->is_enabled) : $locked->is_enabled,
        ];
    }

    private function dispatchUpdatedEvent(CmsMenu $menu, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new MenuUpdated(
            menuId: $menu->id,
            key: $menu->key,
            isEnabled: $menu->is_enabled,
            actorId: $actorId,
        )));
    }
}
