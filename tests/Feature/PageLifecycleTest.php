<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Studeo\Cms\Actions\CreatePageAction;
use Studeo\Cms\Actions\DeletePageAction;
use Studeo\Cms\Actions\PublishPageAction;
use Studeo\Cms\Actions\UnpublishPageAction;
use Studeo\Cms\Actions\UpdatePageAction;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreatePageInput;
use Studeo\Cms\Data\UpdatePageInput;
use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Enums\CmsVisibility;
use Studeo\Cms\Events\PageCreated;
use Studeo\Cms\Events\PageDeleted;
use Studeo\Cms\Events\PagePublished;
use Studeo\Cms\Events\PageUnpublished;
use Studeo\Cms\Events\PageUpdated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\DuplicatePathException;
use Studeo\Cms\Exceptions\InvalidHierarchyException;
use Studeo\Cms\Queries\GetPageByIdQuery;
use Studeo\Cms\Queries\GetPageByPathQuery;
use Studeo\Cms\Queries\ListPagesQuery;
use Studeo\Cms\Services\CmsContentBridge;
use Studeo\Cms\Support\DenyAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllContentAuthorizer;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Models\Document;

beforeEach(function (): void {
    app()->bind(CmsAuthorizer::class, AllowAllCmsAuthorizer::class);
    app()->bind(ContentAuthorizer::class, AllowAllContentAuthorizer::class);
});

it('creates home, root, and nested pages with normalized paths and post-commit events', function (): void {
    Event::fake([PageCreated::class]);

    $create = app(CreatePageAction::class);

    $home = $create(CreatePageInput::fromValidated([
        'title' => 'FluxNRG Home',
        'slug' => 'home',
        'is_home' => true,
        'status' => 'published',
    ]), 'actor-1');

    $solutions = $create(CreatePageInput::fromValidated([
        'title' => 'Solutions',
        'slug' => 'solutions',
    ]), 'actor-1');

    $power = $create(CreatePageInput::fromValidated([
        'title' => 'Data Center Power',
        'slug' => 'data-center-power',
        'parent_id' => $solutions->id,
    ]), 'actor-1');

    expect($home->path)->toBe('')
        ->and($home->is_home)->toBeTrue()
        ->and($home->status)->toBe(CmsPageStatus::Published)
        ->and($solutions->path)->toBe('solutions')
        ->and($power->path)->toBe('solutions/data-center-power');

    Event::assertDispatchedTimes(PageCreated::class, 3);
    Event::assertDispatched(PageCreated::class, static fn (PageCreated $event): bool => $event->pageId === $power->id && $event->path === 'solutions/data-center-power');
});

it('rejects duplicate paths, duplicate home pages, and home pages with a parent', function (): void {
    $create = app(CreatePageAction::class);

    $home = $create(CreatePageInput::fromValidated([
        'title' => 'Home',
        'slug' => 'home',
        'is_home' => true,
    ]), 'actor-1');

    expect(fn () => $create(CreatePageInput::fromValidated([
        'title' => 'Second Home',
        'slug' => 'home-two',
        'is_home' => true,
    ]), 'actor-1'))->toThrow(DuplicatePathException::class);

    expect(fn () => $create(CreatePageInput::fromValidated([
        'title' => 'Invalid Home',
        'slug' => 'invalid-home',
        'is_home' => true,
        'parent_id' => $home->id,
    ]), 'actor-1'))->toThrow(InvalidHierarchyException::class);

    $create(CreatePageInput::fromValidated([
        'title' => 'About',
        'slug' => 'about',
    ]), 'actor-1');

    expect(fn () => $create(CreatePageInput::fromValidated([
        'title' => 'About Duplicate',
        'slug' => 'about',
    ]), 'actor-1'))->toThrow(DuplicatePathException::class);
});

it('recalculates descendant paths on slug update and rejects hierarchy cycles', function (): void {
    Event::fake([PageUpdated::class]);

    $create = app(CreatePageAction::class);
    $update = app(UpdatePageAction::class);

    $parent = $create(CreatePageInput::fromValidated(['title' => 'Projects', 'slug' => 'projects']), 'actor-1');
    $child = $create(CreatePageInput::fromValidated(['title' => 'Kentucky', 'slug' => 'kentucky', 'parent_id' => $parent->id]), 'actor-1');
    $grandchild = $create(CreatePageInput::fromValidated(['title' => 'Phase One', 'slug' => 'phase-one', 'parent_id' => $child->id]), 'actor-1');

    $updatedParent = $update($parent, UpdatePageInput::fromValidated(['slug' => 'portfolio']), 'actor-1');

    expect($updatedParent->path)->toBe('portfolio')
        ->and($child->fresh()?->path)->toBe('portfolio/kentucky')
        ->and($grandchild->fresh()?->path)->toBe('portfolio/kentucky/phase-one');

    expect(fn () => $update($parent, UpdatePageInput::fromValidated(['parent_id' => $grandchild->id]), 'actor-1'))
        ->toThrow(InvalidHierarchyException::class);

    Event::assertDispatched(PageUpdated::class);
});

it('publishes, schedules, unpublishes, and protects parent deletion while cleaning up leaf documents', function (): void {
    Event::fake([PagePublished::class, PageUnpublished::class, PageDeleted::class]);

    $create = app(CreatePageAction::class);
    $publish = app(PublishPageAction::class);
    $unpublish = app(UnpublishPageAction::class);
    $delete = app(DeletePageAction::class);
    $bridge = app(CmsContentBridge::class);

    $parent = $create(CreatePageInput::fromValidated(['title' => 'About', 'slug' => 'about']), 'actor-1');
    $leaf = $create(CreatePageInput::fromValidated(['title' => 'Team', 'slug' => 'team', 'parent_id' => $parent->id]), 'actor-1');
    $bridge->ensurePageDocument($leaf, 'actor-1');

    expect(Document::query()->count())->toBe(1);

    $publishedFuture = $publish($leaf, 'actor-1', now()->addDay());
    expect($publishedFuture->isLiveAt())->toBeFalse()
        ->and($publishedFuture->isLiveAt(now()->addDays(2)))->toBeTrue();

    $unpublished = $unpublish($leaf, 'actor-1');
    expect($unpublished->status)->toBe(CmsPageStatus::Draft)
        ->and($unpublished->isLiveAt())->toBeFalse();

    expect(fn () => $delete($parent, 'actor-1'))->toThrow(InvalidHierarchyException::class);

    expect($delete($leaf, 'actor-1'))->toBeTrue()
        ->and(Document::query()->count())->toBe(0);

    Event::assertDispatched(PagePublished::class);
    Event::assertDispatched(PageUnpublished::class);
    Event::assertDispatched(PageDeleted::class);
});

it('suppresses post-commit events when a transaction rolls back', function (): void {
    Event::fake([PageCreated::class]);

    $create = app(CreatePageAction::class);

    try {
        DB::transaction(function () use ($create): void {
            $create(CreatePageInput::fromValidated(['title' => 'Temp', 'slug' => 'temp']), 'actor-1');

            throw new RuntimeException('Force rollback');
        });
    } catch (RuntimeException) {
    }

    Event::assertNotDispatched(PageCreated::class);
    expect(app(ListPagesQuery::class)('actor-1'))->toBeEmpty();
});

it('fails closed on actions and admin queries when CmsAuthorizer denies access', function (): void {
    $create = app(CreatePageAction::class);
    $page = $create(CreatePageInput::fromValidated([
        'title' => 'Public Page',
        'slug' => 'public-page',
        'visibility' => CmsVisibility::Public->value,
    ]), 'actor-1');

    app()->bind(CmsAuthorizer::class, DenyAllCmsAuthorizer::class);

    expect(fn () => app(CreatePageAction::class)(CreatePageInput::fromValidated(['title' => 'X', 'slug' => 'x']), 'actor-1'))
        ->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(UpdatePageAction::class)($page, UpdatePageInput::fromValidated(['title' => 'Y']), 'actor-1'))
        ->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(PublishPageAction::class)($page, 'actor-1'))
        ->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(UnpublishPageAction::class)($page, 'actor-1'))
        ->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(DeletePageAction::class)($page, 'actor-1'))
        ->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(GetPageByIdQuery::class)($page->id, 'actor-1'))
        ->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(GetPageByPathQuery::class)('public-page', 'actor-1'))
        ->toThrow(CmsAuthorizationException::class)
        ->and(fn () => app(ListPagesQuery::class)('actor-1'))
        ->toThrow(CmsAuthorizationException::class);
});
