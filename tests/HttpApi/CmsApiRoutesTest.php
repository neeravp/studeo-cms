<?php

declare(strict_types=1);

use Studeo\Cms\Contracts\CmsActorResolver;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Support\DenyAllCmsAuthorizer;
use Studeo\Cms\Tests\HttpApiTestCase;
use Studeo\Cms\Tests\Support\AllowAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllContentAuthorizer;
use Studeo\Content\Contracts\ContentAuthorizer;

beforeEach(function (): void {
    app()->bind(ContentAuthorizer::class, AllowAllContentAuthorizer::class);
    app()->bind(CmsAuthorizer::class, AllowAllCmsAuthorizer::class);
});

function actingAsCmsApiActor(?string $actorId): void
{
    app()->bind(CmsActorResolver::class, static fn (): CmsActorResolver => new class($actorId) implements CmsActorResolver
    {
        public function __construct(private readonly ?string $actorId) {}

        public function resolveActorId(): ?string
        {
            return $this->actorId;
        }
    });
}

it('requires authentication on protected endpoints and enforces fail-closed CmsAuthorizer', function (): void {
    /** @var HttpApiTestCase $this */
    actingAsCmsApiActor(null);

    $this->getJson('/api/cms/pages')
        ->assertUnauthorized()
        ->assertJsonPath('error', 'unauthenticated');

    actingAsCmsApiActor('editor-1');
    app()->bind(CmsAuthorizer::class, DenyAllCmsAuthorizer::class);

    $this->getJson('/api/cms/pages')
        ->assertForbidden()
        ->assertJsonPath('error', 'forbidden');
});

it('serves CRUD, page reordering, menus, and public resolution over opted-in JSON routes', function (): void {
    /** @var HttpApiTestCase $this */
    actingAsCmsApiActor('editor-1');

    // Pages CRUD + publish + reorder
    $home = $this->postJson('/api/cms/pages', [
        'title' => 'Home',
        'slug' => 'home',
        'is_home' => true,
        'status' => 'published',
    ])->assertCreated()->assertJsonPath('data.path', '')->json('data');

    $about = $this->postJson('/api/cms/pages', [
        'title' => 'About',
        'slug' => 'about',
        'status' => 'draft',
    ])->assertCreated()->assertJsonPath('data.position', 1)->json('data');

    $this->postJson("/api/cms/pages/{$about['id']}/publish")
        ->assertOk()
        ->assertJsonPath('data.status', 'published');

    $this->putJson('/api/cms/pages/order', [
        'parent_id' => null,
        'page_ids' => [$about['id'], $home['id']],
    ])->assertNoContent();

    $this->getJson('/api/cms/pages')
        ->assertOk()
        ->assertJsonPath('data.0.slug', 'about')
        ->assertJsonPath('data.1.slug', 'home');

    // Fragments CRUD + public read
    $fragment = $this->postJson('/api/cms/fragments', [
        'key' => 'footer_copy',
        'name' => 'Footer Copy',
    ])->assertCreated()->assertJsonPath('data.key', 'footer_copy')->json('data');

    // Redirects CRUD
    $redirect = $this->postJson('/api/cms/redirects', [
        'source_path' => 'old-about',
        'target_url' => '/about',
        'status_code' => 301,
    ])->assertCreated()->assertJsonPath('data.source_path', 'old-about')->json('data');

    // Menus & Menu Items CRUD + reorder
    $menu = $this->postJson('/api/cms/menus', [
        'key' => 'primary_nav',
        'name' => 'Primary Nav',
        'max_root_items' => 3,
        'max_depth' => 2,
    ])->assertCreated()->assertJsonPath('data.key', 'primary_nav')->json('data');

    $itemA = $this->postJson("/api/cms/menus/{$menu['id']}/items", [
        'label' => 'About',
        'page_id' => $about['id'],
    ])->assertCreated()->json('data');

    $itemB = $this->postJson("/api/cms/menus/{$menu['id']}/items", [
        'label' => 'Contact',
        'url' => '/contact',
    ])->assertCreated()->json('data');

    $this->putJson("/api/cms/menus/{$menu['id']}/items/order", [
        'parent_id' => null,
        'item_ids' => [$itemB['id'], $itemA['id']],
    ])->assertNoContent();

    // Public anonymous reads
    actingAsCmsApiActor(null);

    $this->getJson('/api/cms/resolve?path=/about')
        ->assertOk()
        ->assertJsonPath('data.status', 'page')
        ->assertJsonPath('data.page.slug', 'about');

    $this->getJson('/api/cms/sitemap?base_url=https://example.test')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/cms/fragments/footer_copy')
        ->assertOk()
        ->assertJsonPath('data.fragment.key', 'footer_copy');

    $this->getJson('/api/cms/menus/primary_nav')
        ->assertOk()
        ->assertJsonPath('data.items.0.href', '/contact')
        ->assertJsonPath('data.items.1.href', '/about');

    // Clean teardown via DELETE endpoints
    actingAsCmsApiActor('editor-1');

    $this->deleteJson("/api/cms/menu-items/{$itemA['id']}")->assertNoContent();
    $this->deleteJson("/api/cms/menus/{$menu['id']}")->assertNoContent();
    $this->deleteJson("/api/cms/redirects/{$redirect['id']}")->assertNoContent();
    $this->deleteJson("/api/cms/fragments/{$fragment['id']}")->assertNoContent();
    $this->postJson("/api/cms/pages/{$about['id']}/unpublish")->assertOk()->assertJsonPath('data.status', 'draft');
    $this->deleteJson("/api/cms/pages/{$about['id']}")->assertNoContent();
});

it('maps domain exceptions cleanly to JSON statuses and hides menu APIs when cms.menus.enabled is false', function (): void {
    /** @var HttpApiTestCase $this */
    actingAsCmsApiActor('editor-1');

    $menu = $this->postJson('/api/cms/menus', [
        'key' => 'header',
        'name' => 'Header',
        'max_root_items' => 1,
    ])->assertCreated()->json('data');

    $this->postJson('/api/cms/menus', [
        'key' => 'header',
        'name' => 'Duplicate',
    ])->assertStatus(409)->assertJsonPath('error', 'duplicate_key');

    $this->postJson("/api/cms/menus/{$menu['id']}/items", [
        'label' => 'Broken',
    ])->assertStatus(422)->assertJsonPath('error', 'invalid_menu');

    $this->getJson('/api/cms/pages/999999')
        ->assertNotFound()
        ->assertJsonPath('error', 'not_found');

    config()->set('cms.structure.frozen', true);

    $this->postJson('/api/cms/pages', [
        'title' => 'Blocked',
        'slug' => 'blocked',
    ])->assertStatus(409)->assertJsonPath('error', 'structure_frozen');

    config()->set('cms.structure.frozen', false);
    config()->set('cms.menus.enabled', false);

    $this->getJson('/api/cms/menus/header')->assertNotFound();
    $this->getJson('/api/cms/menus')->assertNotFound();
});
