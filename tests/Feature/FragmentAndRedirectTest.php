<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Studeo\Cms\Actions\CreateFragmentAction;
use Studeo\Cms\Actions\CreatePageAction;
use Studeo\Cms\Actions\CreateRedirectAction;
use Studeo\Cms\Actions\DeleteFragmentAction;
use Studeo\Cms\Actions\DeleteRedirectAction;
use Studeo\Cms\Actions\UpdateFragmentAction;
use Studeo\Cms\Actions\UpdatePageAction;
use Studeo\Cms\Actions\UpdateRedirectAction;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreateFragmentInput;
use Studeo\Cms\Data\CreatePageInput;
use Studeo\Cms\Data\CreateRedirectInput;
use Studeo\Cms\Data\UpdateFragmentInput;
use Studeo\Cms\Data\UpdatePageInput;
use Studeo\Cms\Data\UpdateRedirectInput;
use Studeo\Cms\Events\FragmentCreated;
use Studeo\Cms\Events\FragmentDeleted;
use Studeo\Cms\Events\FragmentUpdated;
use Studeo\Cms\Events\RedirectCreated;
use Studeo\Cms\Events\RedirectDeleted;
use Studeo\Cms\Events\RedirectUpdated;
use Studeo\Cms\Exceptions\DuplicateKeyException;
use Studeo\Cms\Exceptions\DuplicatePathException;
use Studeo\Cms\Exceptions\InvalidRedirectException;
use Studeo\Cms\Models\CmsRedirect;
use Studeo\Cms\Queries\GetFragmentByKeyQuery;
use Studeo\Cms\Queries\ListFragmentsQuery;
use Studeo\Cms\Queries\ListRedirectsQuery;
use Studeo\Cms\Services\CmsContentBridge;
use Studeo\Cms\Tests\Support\AllowAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllContentAuthorizer;
use Studeo\Content\Actions\CreateSectionAction;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Data\CreateSectionInput;
use Studeo\Content\Models\Document;

beforeEach(function (): void {
    app()->bind(CmsAuthorizer::class, AllowAllCmsAuthorizer::class);
    app()->bind(ContentAuthorizer::class, AllowAllContentAuthorizer::class);
});

it('creates, updates, queries, and deletes fragments along with attached documents', function (): void {
    Event::fake([FragmentCreated::class, FragmentUpdated::class, FragmentDeleted::class]);

    $create = app(CreateFragmentAction::class);
    $update = app(UpdateFragmentAction::class);
    $delete = app(DeleteFragmentAction::class);
    $bridge = app(CmsContentBridge::class);

    $fragment = $create(CreateFragmentInput::fromValidated([
        'key' => 'site_footer',
        'name' => 'Site Footer',
        'description' => 'Global footer band',
    ]), 'actor-1');

    $document = $bridge->ensureFragmentDocument($fragment, 'actor-1');
    app(CreateSectionAction::class)($document, CreateSectionInput::fromValidated([
        'key' => 'legal',
        'heading' => 'Copyright',
    ]), 'actor-1');

    expect(fn () => $create(CreateFragmentInput::fromValidated([
        'key' => 'site_footer',
        'name' => 'Duplicate',
    ]), 'actor-1'))->toThrow(DuplicateKeyException::class);

    $resolved = app(GetFragmentByKeyQuery::class)('site_footer');
    expect($resolved)->not->toBeNull()
        ->and($resolved?->fragment->key)->toBe('site_footer')
        ->and($resolved?->document?->section('legal')?->heading)->toBe('Copyright');

    $disabled = $update($fragment, UpdateFragmentInput::fromValidated(['is_enabled' => false]), 'actor-1');
    expect(app(GetFragmentByKeyQuery::class)('site_footer'))->toBeNull()
        ->and(app(GetFragmentByKeyQuery::class)('site_footer', false))->not->toBeNull()
        ->and(app(ListFragmentsQuery::class)('actor-1'))->toHaveCount(1);

    expect($delete($disabled, 'actor-1'))->toBeTrue()
        ->and(Document::query()->count())->toBe(0);

    Event::assertDispatched(FragmentCreated::class);
    Event::assertDispatched(FragmentUpdated::class);
    Event::assertDispatched(FragmentDeleted::class);
});

it('manages redirects safely and blocks self-redirects, unsafe targets, and unsupported status codes', function (): void {
    Event::fake([RedirectCreated::class, RedirectUpdated::class, RedirectDeleted::class]);

    $create = app(CreateRedirectAction::class);
    $update = app(UpdateRedirectAction::class);
    $delete = app(DeleteRedirectAction::class);

    $redirect = $create(CreateRedirectInput::fromValidated([
        'source_path' => '/old-solutions/',
        'target_url' => '/solutions',
        'status_code' => 301,
    ]), 'actor-1');

    expect($redirect->source_path)->toBe('old-solutions')
        ->and(app(ListRedirectsQuery::class)('actor-1'))->toHaveCount(1);

    expect(fn () => $create(CreateRedirectInput::fromValidated([
        'source_path' => 'old-solutions',
        'target_url' => '/other',
    ]), 'actor-1'))->toThrow(DuplicatePathException::class);

    expect(fn () => $create(CreateRedirectInput::fromValidated([
        'source_path' => 'loop',
        'target_url' => '/loop?foo=bar',
    ]), 'actor-1'))->toThrow(InvalidRedirectException::class);

    expect(fn () => $create(CreateRedirectInput::fromValidated([
        'source_path' => 'xss',
        'target_url' => 'javascript:alert(1)',
    ]), 'actor-1'))->toThrow(InvalidRedirectException::class);

    expect(fn () => $create(CreateRedirectInput::fromValidated([
        'source_path' => 'bad-code',
        'target_url' => '/solutions',
        'status_code' => 307,
    ]), 'actor-1'))->toThrow(InvalidRedirectException::class);

    $updated = $update($redirect, UpdateRedirectInput::fromValidated([
        'target_url' => 'https://fluxnrg.com/solutions',
        'status_code' => 302,
        'is_active' => false,
    ]), 'actor-1');

    expect($updated->status_code)->toBe(302)
        ->and($updated->is_active)->toBeFalse();

    expect($delete($updated, 'actor-1'))->toBeTrue();

    Event::assertDispatched(RedirectCreated::class);
    Event::assertDispatched(RedirectUpdated::class);
    Event::assertDispatched(RedirectDeleted::class);
});

it('creates automatic 301 redirects when published page paths change and clears conflicting redirect loops', function (): void {
    $createPage = app(CreatePageAction::class);
    $updatePage = app(UpdatePageAction::class);

    $draft = $createPage(CreatePageInput::fromValidated([
        'title' => 'Draft Page',
        'slug' => 'draft-one',
        'status' => 'draft',
    ]), 'actor-1');

    $updatePage($draft, UpdatePageInput::fromValidated(['slug' => 'draft-two']), 'actor-1');
    expect(CmsRedirect::query()->count())->toBe(0);

    $live = $createPage(CreatePageInput::fromValidated([
        'title' => 'Approach',
        'slug' => 'our-approach',
        'status' => 'published',
    ]), 'actor-1');

    $updatePage($live, UpdatePageInput::fromValidated(['slug' => 'approach']), 'actor-1');

    $autoRedirect = CmsRedirect::query()->where('source_path', 'our-approach')->first();
    expect($autoRedirect)->not->toBeNull()
        ->and($autoRedirect?->target_url)->toBe('/approach')
        ->and($autoRedirect?->status_code)->toBe(301);

    $updatePage($live, UpdatePageInput::fromValidated(['slug' => 'our-approach']), 'actor-1');

    expect(CmsRedirect::query()->where('source_path', 'our-approach')->exists())->toBeFalse()
        ->and(CmsRedirect::query()->where('source_path', 'approach')->exists())->toBeTrue();
});
