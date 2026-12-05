<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Studeo\Cms\Actions\CreateMenuAction;
use Studeo\Cms\Actions\CreateMenuItemAction;
use Studeo\Cms\Actions\CreatePageAction;
use Studeo\Cms\Actions\DeleteMenuAction;
use Studeo\Cms\Actions\DeleteMenuItemAction;
use Studeo\Cms\Actions\DeletePageAction;
use Studeo\Cms\Actions\ReorderMenuItemsAction;
use Studeo\Cms\Actions\UpdateMenuAction;
use Studeo\Cms\Actions\UpdateMenuItemAction;
use Studeo\Cms\Actions\UpdatePageAction;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreateMenuInput;
use Studeo\Cms\Data\CreateMenuItemInput;
use Studeo\Cms\Data\CreatePageInput;
use Studeo\Cms\Data\ReorderMenuItemsInput;
use Studeo\Cms\Data\UpdateMenuInput;
use Studeo\Cms\Data\UpdateMenuItemInput;
use Studeo\Cms\Data\UpdatePageInput;
use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Enums\CmsVisibility;
use Studeo\Cms\Enums\MenuTarget;
use Studeo\Cms\Events\MenuCreated;
use Studeo\Cms\Events\MenuDeleted;
use Studeo\Cms\Events\MenuItemCreated;
use Studeo\Cms\Events\MenuItemDeleted;
use Studeo\Cms\Events\MenuItemsReordered;
use Studeo\Cms\Events\MenuItemUpdated;
use Studeo\Cms\Events\MenuUpdated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Exceptions\DuplicateKeyException;
use Studeo\Cms\Exceptions\InvalidMenuException;
use Studeo\Cms\Models\CmsMenuItem;
use Studeo\Cms\Queries\GetMenuByIdQuery;
use Studeo\Cms\Queries\GetMenuByKeyQuery;
use Studeo\Cms\Queries\ListMenusQuery;
use Studeo\Cms\Support\DenyAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllContentAuthorizer;
use Studeo\Content\Contracts\ContentAuthorizer;

beforeEach(function (): void {
    app()->bind(CmsAuthorizer::class, AllowAllCmsAuthorizer::class);
    app()->bind(ContentAuthorizer::class, AllowAllContentAuthorizer::class);
});

it('creates, updates, reorders, and deletes bounded menus and items with post-commit events', function (): void {
    Event::fake([
        MenuCreated::class,
        MenuUpdated::class,
        MenuDeleted::class,
        MenuItemCreated::class,
        MenuItemUpdated::class,
        MenuItemsReordered::class,
        MenuItemDeleted::class,
    ]);

    $createMenu = app(CreateMenuAction::class);
    $updateMenu = app(UpdateMenuAction::class);
    $deleteMenu = app(DeleteMenuAction::class);
    $createItem = app(CreateMenuItemAction::class);
    $updateItem = app(UpdateMenuItemAction::class);
    $reorderItems = app(ReorderMenuItemsAction::class);
    $deleteItem = app(DeleteMenuItemAction::class);

    $menu = $createMenu(CreateMenuInput::fromValidated([
        'key' => 'main_nav',
        'name' => 'Main Navigation',
        'description' => 'Primary header menu',
        'max_root_items' => 2,
        'max_depth' => 2,
    ]), 'actor-1');

    expect(fn () => $createMenu(CreateMenuInput::fromValidated([
        'key' => 'main_nav',
        'name' => 'Duplicate',
    ]), 'actor-1'))->toThrow(DuplicateKeyException::class);

    $first = $createItem(CreateMenuItemInput::fromValidated([
        'menu_id' => $menu->id,
        'label' => 'Home',
        'url' => '/',
    ]), 'actor-1');

    $second = $createItem(CreateMenuItemInput::fromValidated([
        'menu_id' => $menu->id,
        'label' => 'Services',
        'url' => '#services',
    ]), 'actor-1');

    // max_root_items caps top-level items while dropdown children under a root stay allowed.
    expect(fn () => $createItem(CreateMenuItemInput::fromValidated([
        'menu_id' => $menu->id,
        'label' => 'Third Root',
        'url' => '/overflow',
    ]), 'actor-1'))->toThrow(InvalidMenuException::class);

    $child = $createItem(CreateMenuItemInput::fromValidated([
        'menu_id' => $menu->id,
        'parent_id' => $second->id,
        'label' => 'Advisory',
        'url' => '/advisory',
        'target' => MenuTarget::Blank->value,
    ]), 'actor-1');

    // max_depth = 2 blocks depth 3 nesting.
    expect(fn () => $createItem(CreateMenuItemInput::fromValidated([
        'menu_id' => $menu->id,
        'parent_id' => $child->id,
        'label' => 'Too Deep',
        'url' => '/deep',
    ]), 'actor-1'))->toThrow(InvalidMenuException::class);

    // Reorder root items and verify no-op returns false.
    expect($reorderItems(ReorderMenuItemsInput::fromValidated([
        'menu_id' => $menu->id,
        'parent_id' => null,
        'item_ids' => [$first->id, $second->id],
    ]), 'actor-1'))->toBeFalse()
        ->and($reorderItems(ReorderMenuItemsInput::fromValidated([
            'menu_id' => $menu->id,
            'parent_id' => null,
            'item_ids' => [$second->id, $first->id],
        ]), 'actor-1'))->toBeTrue();

    expect($updateItem($child, UpdateMenuItemInput::fromValidated(['label' => 'PMO Advisory']), 'actor-1')->label)
        ->toBe('PMO Advisory');

    // Lowering max_root_items or max_depth below existing items fails.
    expect(fn () => $updateMenu($menu, UpdateMenuInput::fromValidated(['max_root_items' => 1]), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => $updateMenu($menu, UpdateMenuInput::fromValidated(['max_depth' => 1]), 'actor-1'))
        ->toThrow(InvalidMenuException::class);

    expect($updateMenu($menu, UpdateMenuInput::fromValidated(['max_root_items' => 4]), 'actor-1')->max_root_items)
        ->toBe(4);

    // Deleting a parent item with children fails until the child is removed.
    expect(fn () => $deleteItem($second, 'actor-1'))->toThrow(InvalidMenuException::class)
        ->and($deleteItem($child, 'actor-1'))->toBeTrue()
        ->and(app(GetMenuByIdQuery::class)($menu->id, 'actor-1')?->items)->toHaveCount(2);

    // Create a child again and verify deleting the whole menu cleans up nested parent links cleanly across PG & MySQL.
    $createItem(CreateMenuItemInput::fromValidated([
        'menu_id' => $menu->id,
        'parent_id' => $second->id,
        'label' => 'Re-added Child',
        'url' => '/child',
    ]), 'actor-1');

    expect($deleteMenu($menu, 'actor-1'))->toBeTrue()
        ->and(app(ListMenusQuery::class)('actor-1'))->toBeEmpty();

    Event::assertDispatched(MenuCreated::class);
    Event::assertDispatched(MenuUpdated::class);
    Event::assertDispatched(MenuDeleted::class);
    Event::assertDispatched(MenuItemCreated::class);
    Event::assertDispatched(MenuItemUpdated::class);
    Event::assertDispatched(MenuItemsReordered::class);
    Event::assertDispatched(MenuItemDeleted::class);
});

it('rejects cross-menu parents, hierarchy cycles, invalid subtree moves, missing pages, and unsafe destinations', function (): void {
    $createMenu = app(CreateMenuAction::class);
    $createItem = app(CreateMenuItemAction::class);
    $updateItem = app(UpdateMenuItemAction::class);

    $menuA = $createMenu(CreateMenuInput::fromValidated([
        'key' => 'menu_a',
        'name' => 'Menu A',
        'max_depth' => 2,
    ]), 'actor-1');

    $menuB = $createMenu(CreateMenuInput::fromValidated([
        'key' => 'menu_b',
        'name' => 'Menu B',
        'max_depth' => 2,
    ]), 'actor-1');

    $rootA1 = $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menuA->id, 'label' => 'A1', 'url' => '/a1']), 'actor-1');
    $rootA2 = $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menuA->id, 'label' => 'A2', 'url' => '/a2']), 'actor-1');
    $childA2 = $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menuA->id, 'parent_id' => $rootA2->id, 'label' => 'A2 Child', 'url' => '/a2-child']), 'actor-1');
    $itemB = $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menuB->id, 'label' => 'B1', 'url' => '/b1']), 'actor-1');

    // Missing, ambiguous, unsafe URL, missing page
    expect(fn () => $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menuA->id, 'label' => 'Missing Dest']), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menuA->id, 'label' => 'Both', 'page_id' => 1, 'url' => '/both']), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menuA->id, 'label' => 'XSS', 'url' => 'javascript:alert(1)']), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menuA->id, 'label' => 'Bad Page', 'page_id' => 99999]), 'actor-1'))
        ->toThrow(CmsNotFoundException::class);

    // Cross-menu parent, self-parent cycle, ancestor cycle, subtree depth overflow
    expect(fn () => $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menuA->id, 'parent_id' => $itemB->id, 'label' => 'Cross', 'url' => '/x']), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => $updateItem($rootA1, UpdateMenuItemInput::fromValidated(['parent_id' => $rootA1->id]), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => $updateItem($rootA2, UpdateMenuItemInput::fromValidated(['parent_id' => $childA2->id]), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => $updateItem($rootA2, UpdateMenuItemInput::fromValidated(['parent_id' => $rootA1->id]), 'actor-1'))
        ->toThrow(InvalidMenuException::class);
});

it('resolves live page hrefs dynamically and omits draft, hidden, deleted, and unauthorized items', function (): void {
    $createPage = app(CreatePageAction::class);
    $updatePage = app(UpdatePageAction::class);
    $deletePage = app(DeletePageAction::class);
    $createMenu = app(CreateMenuAction::class);
    $createItem = app(CreateMenuItemAction::class);
    $resolveMenu = app(GetMenuByKeyQuery::class);

    $home = $createPage(CreatePageInput::fromValidated([
        'title' => 'Home',
        'slug' => 'home',
        'is_home' => true,
        'status' => CmsPageStatus::Published->value,
    ]), 'actor-1');

    $services = $createPage(CreatePageInput::fromValidated([
        'title' => 'Services',
        'slug' => 'services',
        'status' => CmsPageStatus::Published->value,
    ]), 'actor-1');

    $draftPage = $createPage(CreatePageInput::fromValidated([
        'title' => 'Upcoming',
        'slug' => 'upcoming',
        'status' => CmsPageStatus::Draft->value,
    ]), 'actor-1');

    $membersPage = $createPage(CreatePageInput::fromValidated([
        'title' => 'Portal',
        'slug' => 'portal',
        'status' => CmsPageStatus::Published->value,
        'visibility' => CmsVisibility::Authenticated->value,
    ]), 'actor-1');

    $menu = $createMenu(CreateMenuInput::fromValidated([
        'key' => 'header',
        'name' => 'Header',
        'max_depth' => 2,
    ]), 'actor-1');

    $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menu->id, 'label' => 'Home', 'page_id' => $home->id]), 'actor-1');
    $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menu->id, 'label' => 'Services', 'page_id' => $services->id]), 'actor-1');
    $draftParent = $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menu->id, 'label' => 'Upcoming', 'page_id' => $draftPage->id]), 'actor-1');
    $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menu->id, 'parent_id' => $draftParent->id, 'label' => 'Orphan Child', 'url' => '/child']), 'actor-1');
    $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menu->id, 'label' => 'Portal', 'page_id' => $membersPage->id]), 'actor-1');
    $createItem(CreateMenuItemInput::fromValidated(['menu_id' => $menu->id, 'label' => 'Hidden', 'url' => '/hidden', 'is_visible' => false]), 'actor-1');

    // Update page slug and confirm menu resolves live updated href without updating menu item rows.
    $updatePage($services, UpdatePageInput::fromValidated(['slug' => 'offerings']), 'actor-1');

    $guestMenu = $resolveMenu('header');
    expect($guestMenu)->not->toBeNull()
        ->and(array_map(static fn ($item): string => $item->href, $guestMenu->items ?? []))->toBe(['/', '/offerings']);

    $memberMenu = $resolveMenu('header', 'member-1');
    expect(array_map(static fn ($item): string => $item->href, $memberMenu->items ?? []))->toBe(['/', '/offerings', '/portal']);

    // Deleting a referenced page nulls page_id on the item and removes it from resolved output.
    $deletePage($membersPage, 'actor-1');
    expect(CmsMenuItem::query()->where('label', 'Portal')->value('page_id'))->toBeNull()
        ->and(array_map(static fn ($item): string => $item->href, $resolveMenu('header', 'member-1')->items ?? []))
        ->toBe(['/', '/offerings']);
});

it('disables menu queries and rejects menu writes cleanly when cms.menus.enabled is false', function (): void {
    $menu = app(CreateMenuAction::class)(CreateMenuInput::fromValidated([
        'key' => 'header',
        'name' => 'Header',
    ]), 'actor-1');

    $item = app(CreateMenuItemAction::class)(CreateMenuItemInput::fromValidated([
        'menu_id' => $menu->id,
        'label' => 'Home',
        'url' => '/',
    ]), 'actor-1');

    config()->set('cms.menus.enabled', false);

    expect(app(GetMenuByKeyQuery::class)('header'))->toBeNull()
        ->and(app(ListMenusQuery::class)('actor-1'))->toBe([])
        ->and(app(GetMenuByIdQuery::class)($menu->id, 'actor-1'))->toBeNull();

    // Authorization still executes before disabled checks.
    app()->bind(CmsAuthorizer::class, DenyAllCmsAuthorizer::class);
    expect(fn () => app(CreateMenuAction::class)(CreateMenuInput::fromValidated(['key' => 'x', 'name' => 'X']), 'actor-1'))
        ->toThrow(CmsAuthorizationException::class);

    app()->bind(CmsAuthorizer::class, AllowAllCmsAuthorizer::class);

    expect(fn () => app(CreateMenuAction::class)(CreateMenuInput::fromValidated(['key' => 'footer', 'name' => 'Footer']), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => app(UpdateMenuAction::class)($menu, UpdateMenuInput::fromValidated(['name' => 'X']), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => app(DeleteMenuAction::class)($menu, 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => app(CreateMenuItemAction::class)(CreateMenuItemInput::fromValidated(['menu_id' => $menu->id, 'label' => 'New', 'url' => '/new']), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => app(UpdateMenuItemAction::class)($item, UpdateMenuItemInput::fromValidated(['label' => 'New']), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => app(ReorderMenuItemsAction::class)(ReorderMenuItemsInput::fromValidated(['menu_id' => $menu->id, 'item_ids' => [$item->id]]), 'actor-1'))
        ->toThrow(InvalidMenuException::class)
        ->and(fn () => app(DeleteMenuItemAction::class)($item, 'actor-1'))
        ->toThrow(InvalidMenuException::class);
});

it('suppresses menu post-commit events on rollback and fails closed under DenyAllCmsAuthorizer', function (): void {
    Event::fake([MenuCreated::class]);

    $menu = app(CreateMenuAction::class)(CreateMenuInput::fromValidated([
        'key' => 'footer',
        'name' => 'Footer',
    ]), 'actor-1');

    $item = app(CreateMenuItemAction::class)(CreateMenuItemInput::fromValidated([
        'menu_id' => $menu->id,
        'label' => 'Privacy',
        'url' => '/privacy',
    ]), 'actor-1');

    Event::fake([MenuCreated::class]);

    try {
        DB::transaction(function (): void {
            app(CreateMenuAction::class)(CreateMenuInput::fromValidated(['key' => 'rolled_back', 'name' => 'Temp']), 'actor-1');

            throw new RuntimeException('Force rollback');
        });
    } catch (RuntimeException) {
    }

    Event::assertNotDispatched(MenuCreated::class);

    app()->bind(CmsAuthorizer::class, DenyAllCmsAuthorizer::class);

    expect(fn () => app(ListMenusQuery::class)('actor-1'))->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(GetMenuByIdQuery::class)($menu->id, 'actor-1'))->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(UpdateMenuAction::class)($menu, UpdateMenuInput::fromValidated(['name' => 'X']), 'actor-1'))->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(DeleteMenuAction::class)($menu, 'actor-1'))->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(CreateMenuItemAction::class)(CreateMenuItemInput::fromValidated(['menu_id' => $menu->id, 'label' => 'X', 'url' => '/x']), 'actor-1'))->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(UpdateMenuItemAction::class)($item, UpdateMenuItemInput::fromValidated(['label' => 'Y']), 'actor-1'))->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(ReorderMenuItemsAction::class)(ReorderMenuItemsInput::fromValidated(['menu_id' => $menu->id, 'item_ids' => [$item->id]]), 'actor-1'))->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(DeleteMenuItemAction::class)($item, 'actor-1'))->toThrow(CmsAuthorizationException::class);
});
