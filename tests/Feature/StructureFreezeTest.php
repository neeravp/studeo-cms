<?php

declare(strict_types=1);

use Studeo\Cms\Actions\CreateFragmentAction;
use Studeo\Cms\Actions\CreateMenuAction;
use Studeo\Cms\Actions\CreateMenuItemAction;
use Studeo\Cms\Actions\CreatePageAction;
use Studeo\Cms\Actions\CreateRedirectAction;
use Studeo\Cms\Actions\DeleteFragmentAction;
use Studeo\Cms\Actions\DeleteMenuAction;
use Studeo\Cms\Actions\DeleteMenuItemAction;
use Studeo\Cms\Actions\DeletePageAction;
use Studeo\Cms\Actions\DeleteRedirectAction;
use Studeo\Cms\Actions\PublishPageAction;
use Studeo\Cms\Actions\ReorderMenuItemsAction;
use Studeo\Cms\Actions\ReorderPagesAction;
use Studeo\Cms\Actions\UnpublishPageAction;
use Studeo\Cms\Actions\UpdateFragmentAction;
use Studeo\Cms\Actions\UpdateMenuAction;
use Studeo\Cms\Actions\UpdateMenuItemAction;
use Studeo\Cms\Actions\UpdatePageAction;
use Studeo\Cms\Actions\UpdateRedirectAction;
use Studeo\Cms\Cms;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreateFragmentInput;
use Studeo\Cms\Data\CreateMenuInput;
use Studeo\Cms\Data\CreateMenuItemInput;
use Studeo\Cms\Data\CreatePageInput;
use Studeo\Cms\Data\CreateRedirectInput;
use Studeo\Cms\Data\ReorderMenuItemsInput;
use Studeo\Cms\Data\ReorderPagesInput;
use Studeo\Cms\Data\UpdateFragmentInput;
use Studeo\Cms\Data\UpdateMenuInput;
use Studeo\Cms\Data\UpdateMenuItemInput;
use Studeo\Cms\Data\UpdatePageInput;
use Studeo\Cms\Data\UpdateRedirectInput;
use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\StructureFrozenException;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Support\DenyAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllContentAuthorizer;
use Studeo\Content\Contracts\ContentAuthorizer;

beforeEach(function (): void {
    app()->bind(CmsAuthorizer::class, AllowAllCmsAuthorizer::class);
    app()->bind(ContentAuthorizer::class, AllowAllContentAuthorizer::class);
});

it('allows page and fragment structural mutations by default when cms.structure.frozen is false', function (): void {
    expect(config('cms.structure.frozen'))->toBeFalse()
        ->and(Cms::isStructureFrozen())->toBeFalse();

    $parent = app(CreatePageAction::class)(CreatePageInput::fromValidated([
        'title' => 'Services',
        'slug' => 'services',
        'template' => 'services',
        'blueprint_key' => 'site.services',
    ]), 'actor-1');

    $child = app(CreatePageAction::class)(CreatePageInput::fromValidated([
        'title' => 'Advisory',
        'slug' => 'advisory',
        'template' => 'default',
        'blueprint_key' => 'site.page',
    ]), 'actor-1');

    $updated = app(UpdatePageAction::class)($child, UpdatePageInput::fromValidated([
        'slug' => 'pmo-advisory',
        'parent_id' => $parent->id,
        'template' => 'service',
        'blueprint_key' => 'site.service',
    ]), 'actor-1');

    expect($updated->path)->toBe('services/pmo-advisory')
        ->and($updated->template)->toBe('service')
        ->and($updated->blueprint_key)->toBe('site.service')
        ->and(app(DeletePageAction::class)($updated, 'actor-1'))->toBeTrue();

    $fragment = app(CreateFragmentAction::class)(CreateFragmentInput::fromValidated([
        'key' => 'site_footer',
        'name' => 'Site Footer',
        'blueprint_key' => 'site.footer',
    ]), 'actor-1');

    $updatedFragment = app(UpdateFragmentAction::class)($fragment, UpdateFragmentInput::fromValidated([
        'key' => 'global_footer',
        'blueprint_key' => 'site.global_footer',
    ]), 'actor-1');

    expect($updatedFragment->key)->toBe('global_footer')
        ->and($updatedFragment->blueprint_key)->toBe('site.global_footer')
        ->and(app(DeleteFragmentAction::class)($updatedFragment, 'actor-1'))->toBeTrue();
});

it('blocks page creation, deletion, and structural metadata edits when cms.structure.frozen is true while preserving content, SEO, publish, and redirect operations', function (): void {
    $parent = app(CreatePageAction::class)(CreatePageInput::fromValidated([
        'title' => 'Services',
        'slug' => 'services',
        'template' => 'services',
        'blueprint_key' => 'site.services',
    ]), 'actor-1');

    $page = app(CreatePageAction::class)(CreatePageInput::fromValidated([
        'title' => 'PMO Setup',
        'slug' => 'pmo-setup',
        'parent_id' => $parent->id,
        'template' => 'service',
        'blueprint_key' => 'site.service',
        'status' => CmsPageStatus::Draft->value,
    ]), 'actor-1');

    config()->set('cms.structure.frozen', true);

    expect(Cms::isStructureFrozen())->toBeTrue();

    // Authorization still executes before freeze checks so unauthorized callers fail closed with CmsAuthorizationException.
    app()->bind(CmsAuthorizer::class, DenyAllCmsAuthorizer::class);
    expect(fn () => app(CreatePageAction::class)(CreatePageInput::fromValidated([
        'title' => 'Blocked Auth',
        'slug' => 'blocked-auth',
    ]), 'actor-1'))->toThrow(CmsAuthorizationException::class);

    app()->bind(CmsAuthorizer::class, AllowAllCmsAuthorizer::class);

    expect(fn () => app(CreatePageAction::class)(CreatePageInput::fromValidated([
        'title' => 'New Landing',
        'slug' => 'new-landing',
    ]), 'actor-1'))->toThrow(StructureFrozenException::class);

    expect(fn () => app(DeletePageAction::class)($page, 'actor-1'))
        ->toThrow(StructureFrozenException::class);

    foreach ([
        ['slug' => 'pmo-renamed'],
        ['parent_id' => null],
        ['is_home' => true],
        ['template' => 'default'],
        ['blueprint_key' => 'site.other'],
    ] as $structuralMutation) {
        expect(fn () => app(UpdatePageAction::class)(
            $page,
            UpdatePageInput::fromValidated($structuralMutation),
            'actor-1',
        ))->toThrow(StructureFrozenException::class);
    }

    // Full-form updates that preserve existing structural fields while modifying copy/SEO remain allowed.
    $updated = app(UpdatePageAction::class)($page, UpdatePageInput::fromValidated([
        'title' => 'PMO Setup & Governance',
        'subtitle' => 'Updated subtitle',
        'slug' => 'pmo-setup',
        'parent_id' => $parent->id,
        'is_home' => false,
        'template' => 'service',
        'blueprint_key' => 'site.service',
        'seo_title' => 'PMO Governance | PMCT Quest',
        'seo_description' => 'Establish portfolio visibility.',
        'is_in_sitemap' => false,
    ]), 'actor-1');

    expect($updated->title)->toBe('PMO Setup & Governance')
        ->and($updated->subtitle)->toBe('Updated subtitle')
        ->and($updated->seo_title)->toBe('PMO Governance | PMCT Quest')
        ->and($updated->is_in_sitemap)->toBeFalse();

    $published = app(PublishPageAction::class)($updated, 'actor-1');
    expect($published->status)->toBe(CmsPageStatus::Published);

    $unpublished = app(UnpublishPageAction::class)($published, 'actor-1');
    expect($unpublished->status)->toBe(CmsPageStatus::Draft);

    $redirect = app(CreateRedirectAction::class)(CreateRedirectInput::fromValidated([
        'source_path' => 'legacy-service',
        'target_url' => '/services/pmo-setup',
        'status_code' => 301,
    ]), 'actor-1');

    $updatedRedirect = app(UpdateRedirectAction::class)($redirect, UpdateRedirectInput::fromValidated([
        'target_url' => '/services',
        'status_code' => 302,
    ]), 'actor-1');

    expect($updatedRedirect->status_code)->toBe(302)
        ->and(app(DeleteRedirectAction::class)($updatedRedirect, 'actor-1'))->toBeTrue();
});

it('blocks fragment creation, deletion, and key or blueprint changes when cms.structure.frozen is true while allowing label and enabled updates', function (): void {
    $fragment = app(CreateFragmentAction::class)(CreateFragmentInput::fromValidated([
        'key' => 'site_footer',
        'name' => 'Site Footer',
        'description' => 'Footer links',
        'blueprint_key' => 'site.footer',
        'is_enabled' => true,
    ]), 'actor-1');

    config()->set('cms.structure.frozen', true);

    expect(fn () => app(CreateFragmentAction::class)(CreateFragmentInput::fromValidated([
        'key' => 'promo_bar',
        'name' => 'Promo Bar',
    ]), 'actor-1'))->toThrow(StructureFrozenException::class);

    expect(fn () => app(DeleteFragmentAction::class)($fragment, 'actor-1'))
        ->toThrow(StructureFrozenException::class);

    foreach ([
        ['key' => 'renamed_footer'],
        ['blueprint_key' => 'site.other_footer'],
    ] as $structuralMutation) {
        expect(fn () => app(UpdateFragmentAction::class)(
            $fragment,
            UpdateFragmentInput::fromValidated($structuralMutation),
            'actor-1',
        ))->toThrow(StructureFrozenException::class);
    }

    $updated = app(UpdateFragmentAction::class)($fragment, UpdateFragmentInput::fromValidated([
        'key' => 'site_footer',
        'blueprint_key' => 'site.footer',
        'name' => 'Global Footer',
        'description' => 'Updated description',
        'is_enabled' => false,
    ]), 'actor-1');

    expect($updated->name)->toBe('Global Footer')
        ->and($updated->description)->toBe('Updated description')
        ->and($updated->is_enabled)->toBeFalse();
});

it('allows sibling page reordering under cms.structure.frozen while keeping fail-closed authorization', function (): void {
    $createPage = app(CreatePageAction::class);

    $first = $createPage(CreatePageInput::fromValidated(['title' => 'First', 'slug' => 'first']), 'actor-1');
    $second = $createPage(CreatePageInput::fromValidated(['title' => 'Second', 'slug' => 'second']), 'actor-1');

    config()->set('cms.structure.frozen', true);

    $changed = app(ReorderPagesAction::class)(ReorderPagesInput::fromValidated([
        'parent_id' => null,
        'page_ids' => [$second->id, $first->id],
    ]), 'actor-1');

    expect($changed)->toBeTrue()
        ->and(CmsPage::query()->whereKey($second->id)->value('position'))->toBe(0)
        ->and(CmsPage::query()->whereKey($first->id)->value('position'))->toBe(1);

    app()->bind(CmsAuthorizer::class, DenyAllCmsAuthorizer::class);

    expect(fn () => app(ReorderPagesAction::class)(ReorderPagesInput::fromValidated([
        'parent_id' => null,
        'page_ids' => [$first->id, $second->id],
    ]), 'actor-1'))->toThrow(CmsAuthorizationException::class);
});

it('freezes menu container creation, deletion, and structural bounds while allowing bounded menu item management', function (): void {
    $menu = app(CreateMenuAction::class)(CreateMenuInput::fromValidated([
        'key' => 'header_nav',
        'name' => 'Header Navigation',
        'max_root_items' => 5,
        'max_depth' => 2,
    ]), 'actor-1');

    $aboutPage = app(CreatePageAction::class)(CreatePageInput::fromValidated([
        'title' => 'About',
        'slug' => 'about',
        'status' => CmsPageStatus::Published->value,
    ]), 'actor-1');

    config()->set('cms.structure.frozen', true);

    expect(fn () => app(CreateMenuAction::class)(CreateMenuInput::fromValidated([
        'key' => 'footer_nav',
        'name' => 'Footer Nav',
    ]), 'actor-1'))->toThrow(StructureFrozenException::class);

    expect(fn () => app(DeleteMenuAction::class)($menu, 'actor-1'))
        ->toThrow(StructureFrozenException::class);

    foreach ([
        ['key' => 'renamed_header'],
        ['max_root_items' => 8],
        ['max_depth' => 3],
    ] as $structuralMutation) {
        expect(fn () => app(UpdateMenuAction::class)(
            $menu,
            UpdateMenuInput::fromValidated($structuralMutation),
            'actor-1',
        ))->toThrow(StructureFrozenException::class);
    }

    $updatedMenu = app(UpdateMenuAction::class)($menu, UpdateMenuInput::fromValidated([
        'key' => 'header_nav',
        'max_root_items' => 5,
        'max_depth' => 2,
        'name' => 'Primary Header Nav',
        'description' => 'Updated menu description',
        'is_enabled' => true,
    ]), 'actor-1');

    expect($updatedMenu->name)->toBe('Primary Header Nav');

    $itemOne = app(CreateMenuItemAction::class)(CreateMenuItemInput::fromValidated([
        'menu_id' => $menu->id,
        'label' => 'About',
        'page_id' => $aboutPage->id,
    ]), 'actor-1');

    $itemTwo = app(CreateMenuItemAction::class)(CreateMenuItemInput::fromValidated([
        'menu_id' => $menu->id,
        'label' => 'Docs',
        'url' => '/docs',
    ]), 'actor-1');

    $updatedItem = app(UpdateMenuItemAction::class)($itemTwo, UpdateMenuItemInput::fromValidated([
        'label' => 'Documentation',
    ]), 'actor-1');

    expect($updatedItem->label)->toBe('Documentation')
        ->and(app(ReorderMenuItemsAction::class)(ReorderMenuItemsInput::fromValidated([
            'menu_id' => $menu->id,
            'parent_id' => null,
            'item_ids' => [$itemTwo->id, $itemOne->id],
        ]), 'actor-1'))->toBeTrue()
        ->and(app(DeleteMenuItemAction::class)($updatedItem, 'actor-1'))->toBeTrue();
});
