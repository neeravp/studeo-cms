<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Studeo\Cms\Actions\CreatePageAction;
use Studeo\Cms\Actions\DeletePageAction;
use Studeo\Cms\Actions\ReorderPagesAction;
use Studeo\Cms\Actions\UpdatePageAction;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreatePageInput;
use Studeo\Cms\Data\ReorderPagesInput;
use Studeo\Cms\Data\UpdatePageInput;
use Studeo\Cms\Events\PagesReordered;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\InvalidHierarchyException;
use Studeo\Cms\Queries\ListPagesQuery;
use Studeo\Cms\Support\DenyAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllContentAuthorizer;
use Studeo\Content\Contracts\ContentAuthorizer;

beforeEach(function (): void {
    app()->bind(CmsAuthorizer::class, AllowAllCmsAuthorizer::class);
    app()->bind(ContentAuthorizer::class, AllowAllContentAuthorizer::class);
});

it('assigns sequential positions on create and atomically reorders root and child siblings', function (): void {
    Event::fake([PagesReordered::class]);

    $create = app(CreatePageAction::class);
    $reorder = app(ReorderPagesAction::class);
    $list = app(ListPagesQuery::class);

    $alpha = $create(CreatePageInput::fromValidated(['title' => 'Alpha', 'slug' => 'alpha']), 'actor-1');
    $beta = $create(CreatePageInput::fromValidated(['title' => 'Beta', 'slug' => 'beta']), 'actor-1');
    $gamma = $create(CreatePageInput::fromValidated(['title' => 'Gamma', 'slug' => 'gamma']), 'actor-1');

    expect($alpha->position)->toBe(0)
        ->and($beta->position)->toBe(1)
        ->and($gamma->position)->toBe(2);

    // Identical order is a no-op and does not dispatch an event.
    expect($reorder(ReorderPagesInput::fromValidated([
        'parent_id' => null,
        'page_ids' => [$alpha->id, $beta->id, $gamma->id],
    ]), 'actor-1'))->toBeFalse();
    Event::assertNotDispatched(PagesReordered::class);

    // Reordering root siblings updates positions atomically and dispatches PagesReordered.
    expect($reorder(ReorderPagesInput::fromValidated([
        'parent_id' => null,
        'page_ids' => [$gamma->id, $alpha->id, $beta->id],
    ]), 'actor-1'))->toBeTrue();

    $rootSlugs = array_map(static fn ($page): string => $page->slug.':'.$page->position, $list('actor-1'));
    expect($rootSlugs)->toBe(['gamma:0', 'alpha:1', 'beta:2']);

    $childOne = $create(CreatePageInput::fromValidated(['title' => 'Child One', 'slug' => 'one', 'parent_id' => $alpha->id]), 'actor-1');
    $childTwo = $create(CreatePageInput::fromValidated(['title' => 'Child Two', 'slug' => 'two', 'parent_id' => $alpha->id]), 'actor-1');

    expect($reorder(ReorderPagesInput::fromValidated([
        'parent_id' => $alpha->id,
        'page_ids' => [$childTwo->id, $childOne->id],
    ]), 'actor-1'))->toBeTrue();

    expect($childTwo->fresh()?->position)->toBe(0)
        ->and($childOne->fresh()?->position)->toBe(1);

    Event::assertDispatchedTimes(PagesReordered::class, 2);
});

it('rejects missing, duplicate, or cross-parent IDs and compacts siblings on delete or reparent', function (): void {
    $create = app(CreatePageAction::class);
    $update = app(UpdatePageAction::class);
    $delete = app(DeletePageAction::class);
    $reorder = app(ReorderPagesAction::class);

    $p1 = $create(CreatePageInput::fromValidated(['title' => 'P1', 'slug' => 'p1']), 'actor-1');
    $p2 = $create(CreatePageInput::fromValidated(['title' => 'P2', 'slug' => 'p2']), 'actor-1');
    $p3 = $create(CreatePageInput::fromValidated(['title' => 'P3', 'slug' => 'p3']), 'actor-1');
    $child = $create(CreatePageInput::fromValidated(['title' => 'C1', 'slug' => 'c1', 'parent_id' => $p1->id]), 'actor-1');

    expect(fn () => $reorder(ReorderPagesInput::fromValidated([
        'parent_id' => null,
        'page_ids' => [$p1->id, $p2->id],
    ]), 'actor-1'))->toThrow(InvalidHierarchyException::class);

    expect(fn () => $reorder(ReorderPagesInput::fromValidated([
        'parent_id' => null,
        'page_ids' => [$p1->id, $p1->id, $p3->id],
    ]), 'actor-1'))->toThrow(InvalidHierarchyException::class);

    expect(fn () => $reorder(ReorderPagesInput::fromValidated([
        'parent_id' => null,
        'page_ids' => [$p1->id, $p2->id, $p3->id, $child->id],
    ]), 'actor-1'))->toThrow(InvalidHierarchyException::class);

    // Deleting middle sibling compacts remaining siblings cleanly to 0..1.
    $delete($p2, 'actor-1');
    expect($p1->fresh()?->position)->toBe(0)
        ->and($p3->fresh()?->position)->toBe(1);

    // Reparenting $p3 under $p1 appends to $p1's children and compacts roots.
    $reparented = $update($p3, UpdatePageInput::fromValidated(['parent_id' => $p1->id]), 'actor-1');
    expect($reparented->position)->toBe(1)
        ->and($p1->fresh()?->position)->toBe(0);
});

it('suppresses PagesReordered on transaction rollback and enforces CmsAbility::PageUpdate', function (): void {
    Event::fake([PagesReordered::class]);

    $create = app(CreatePageAction::class);
    $reorder = app(ReorderPagesAction::class);

    $first = $create(CreatePageInput::fromValidated(['title' => 'First', 'slug' => 'first']), 'actor-1');
    $second = $create(CreatePageInput::fromValidated(['title' => 'Second', 'slug' => 'second']), 'actor-1');

    try {
        DB::transaction(function () use ($reorder, $first, $second): void {
            $reorder(ReorderPagesInput::fromValidated([
                'parent_id' => null,
                'page_ids' => [$second->id, $first->id],
            ]), 'actor-1');

            throw new RuntimeException('Force rollback');
        });
    } catch (RuntimeException) {
    }

    Event::assertNotDispatched(PagesReordered::class);
    expect($first->fresh()?->position)->toBe(0);

    app()->bind(CmsAuthorizer::class, DenyAllCmsAuthorizer::class);

    expect(fn () => app(ReorderPagesAction::class)(ReorderPagesInput::fromValidated([
        'parent_id' => null,
        'page_ids' => [$second->id, $first->id],
    ]), 'actor-1'))->toThrow(CmsAuthorizationException::class);
});
