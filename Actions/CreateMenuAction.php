<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreateMenuInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\MenuCreated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Services\MenuGuardService;
use Studeo\Cms\Services\MenuValidationService;
use Studeo\Cms\Services\StructureFreezeGuard;

final class CreateMenuAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly MenuValidationService $validator,
        private readonly MenuGuardService $guards = new MenuGuardService,
        private readonly StructureFreezeGuard $structureFreeze = new StructureFreezeGuard,
    ) {}

    public function __invoke(CreateMenuInput $input, string $actorId): CmsMenu
    {
        $this->authorize($actorId, $input);
        $this->guards->ensureMenusEnabled();
        $this->structureFreeze->ensureCanCreateMenu();
        $this->validator->validateCreateMenu($input);

        return DB::transaction(fn (): CmsMenu => $this->createWithinTransaction($input, $actorId));
    }

    private function authorize(string $actorId, CreateMenuInput $input): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::MenuCreate, 'menu', null, [
            'key' => $input->key,
        ]);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to create CMS menus.');
        }
    }

    private function createWithinTransaction(CreateMenuInput $input, string $actorId): CmsMenu
    {
        $this->guards->ensureUniqueKey($input->key);

        $menu = CmsMenu::query()->create([
            'key' => $input->key,
            'name' => $input->name,
            'description' => $input->description,
            'max_root_items' => $input->max_root_items,
            'max_depth' => $input->max_depth,
            'is_enabled' => $input->is_enabled,
        ]);

        $this->dispatchCreatedEvent($menu, $actorId);

        return $menu;
    }

    private function dispatchCreatedEvent(CmsMenu $menu, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new MenuCreated(
            menuId: $menu->id,
            key: $menu->key,
            isEnabled: $menu->is_enabled,
            actorId: $actorId,
        )));
    }
}
