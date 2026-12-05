<?php

declare(strict_types=1);

use Studeo\Cms\Actions\CreatePageAction;
use Studeo\Cms\Actions\CreateRedirectAction;
use Studeo\Cms\Contracts\CmsAccessEvaluator;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CmsPageData;
use Studeo\Cms\Data\CreatePageInput;
use Studeo\Cms\Data\CreateRedirectInput;
use Studeo\Cms\Enums\CmsVisibility;
use Studeo\Cms\Enums\RouteResolutionStatus;
use Studeo\Cms\Queries\ListSitemapPagesQuery;
use Studeo\Cms\Queries\ResolvePublicRouteQuery;
use Studeo\Cms\Services\CmsContentBridge;
use Studeo\Cms\Services\CmsSeoService;
use Studeo\Cms\Tests\Support\AllowAllCmsAuthorizer;
use Studeo\Cms\Tests\Support\AllowAllContentAuthorizer;
use Studeo\Content\Actions\CreateSectionAction;
use Studeo\Content\Contracts\ContentAuthorizer;
use Studeo\Content\Data\CreateSectionInput;
use Studeo\Seo\Enums\RobotsDirective;

beforeEach(function (): void {
    app()->bind(CmsAuthorizer::class, AllowAllCmsAuthorizer::class);
    app()->bind(ContentAuthorizer::class, AllowAllContentAuthorizer::class);
});

it('resolves live pages, redirects, access gates, and missing or unsafe paths', function (): void {
    $createPage = app(CreatePageAction::class);
    $createRedirect = app(CreateRedirectAction::class);
    $bridge = app(CmsContentBridge::class);

    $home = $createPage(CreatePageInput::fromValidated([
        'title' => 'Home',
        'slug' => 'home',
        'is_home' => true,
        'status' => 'published',
    ]), 'actor-1');
    $doc = $bridge->ensurePageDocument($home, 'actor-1');
    app(CreateSectionAction::class)($doc, CreateSectionInput::fromValidated(['key' => 'hero', 'heading' => 'Dispatchable Power']), 'actor-1');

    $createPage(CreatePageInput::fromValidated([
        'title' => 'Unpublished',
        'slug' => 'secret-draft',
        'status' => 'draft',
    ]), 'actor-1');

    $createPage(CreatePageInput::fromValidated([
        'title' => 'Members',
        'slug' => 'members',
        'status' => 'published',
        'visibility' => CmsVisibility::Authenticated->value,
        'unauthorized_redirect' => '/login',
    ]), 'actor-1');

    $createPage(CreatePageInput::fromValidated([
        'title' => 'Admin Only',
        'slug' => 'admin-notes',
        'status' => 'published',
        'visibility' => CmsVisibility::Restricted->value,
    ]), 'actor-1');

    $createRedirect(CreateRedirectInput::fromValidated([
        'source_path' => 'legacy-home',
        'target_url' => '/',
        'status_code' => 301,
    ]), 'actor-1');

    $resolve = app(ResolvePublicRouteQuery::class);

    $homeResult = $resolve('/');
    expect($homeResult->status)->toBe(RouteResolutionStatus::Page)
        ->and($homeResult->page?->isHome)->toBeTrue()
        ->and($homeResult->document?->section('hero')?->heading)->toBe('Dispatchable Power');

    expect($resolve('secret-draft')->status)->toBe(RouteResolutionStatus::NotFound)
        ->and($resolve('../etc/passwd')->status)->toBe(RouteResolutionStatus::NotFound);

    $memberGuest = $resolve('/members');
    expect($memberGuest->status)->toBe(RouteResolutionStatus::Unauthorized)
        ->and($memberGuest->unauthorizedRedirect)->toBe('/login')
        ->and($resolve('/members', 'user-42')->status)->toBe(RouteResolutionStatus::Page);

    expect($resolve('/admin-notes', 'user-42')->status)->toBe(RouteResolutionStatus::Unauthorized);

    $redirectResult = $resolve('/legacy-home/', recordRedirectHit: true);
    expect($redirectResult->status)->toBe(RouteResolutionStatus::Redirect)
        ->and($redirectResult->redirect?->targetUrl)->toBe('/')
        ->and($redirectResult->redirect?->hits)->toBe(1);

    app()->bind(CmsAccessEvaluator::class, static fn (): CmsAccessEvaluator => new class implements CmsAccessEvaluator
    {
        public function canView(CmsPageData $page, ?string $actorId): bool
        {
            return $actorId === 'super-admin';
        }
    });

    expect(app(ResolvePublicRouteQuery::class)('/admin-notes', 'super-admin')->status)->toBe(RouteResolutionStatus::Page);
});

it('builds privacy-guarded SEO metadata, breadcrumb JSON-LD, and public sitemap entries', function (): void {
    $createPage = app(CreatePageAction::class);

    $home = $createPage(CreatePageInput::fromValidated([
        'title' => 'Home',
        'slug' => 'home',
        'is_home' => true,
        'status' => 'published',
        'seo_title' => 'FluxNRG Power',
        'seo_description' => 'End-to-end dispatchable power.',
    ]), 'actor-1');

    $child = $createPage(CreatePageInput::fromValidated([
        'title' => 'Kentucky Portfolio',
        'slug' => 'kentucky',
        'parent_id' => $home->id,
        'status' => 'published',
        'seo_description' => '2+ GW pipeline in Kentucky.',
    ]), 'actor-1');

    $draft = $createPage(CreatePageInput::fromValidated([
        'title' => 'Internal Roadmap',
        'slug' => 'roadmap',
        'status' => 'draft',
    ]), 'actor-1');

    $restricted = $createPage(CreatePageInput::fromValidated([
        'title' => 'Investor Deck',
        'slug' => 'investors',
        'status' => 'published',
        'visibility' => CmsVisibility::Restricted->value,
    ]), 'actor-1');

    $seo = app(CmsSeoService::class);
    $childMeta = $seo->forPage($child, 'https://fluxnrg.com');
    $childJson = $seo->serializeJsonLd($childMeta);

    expect($childMeta->isPublic)->toBeTrue()
        ->and($childMeta->robots)->toBe(RobotsDirective::IndexFollow)
        ->and($childMeta->canonicalUrl)->toBe('https://fluxnrg.com/kentucky')
        ->and($childMeta->jsonLd)->toHaveCount(2)
        ->and($childJson)->toContain('WebPage', 'BreadcrumbList', 'Kentucky Portfolio');

    $draftMeta = $seo->forPage($draft, 'https://fluxnrg.com');
    expect($draftMeta->isPublic)->toBeFalse()
        ->and($draftMeta->robots)->toBe(RobotsDirective::NoIndexNoFollow)
        ->and($draftMeta->jsonLd)->toBeEmpty()
        ->and($seo->serializeJsonLd($draftMeta))->toBeNull();

    $restrictedMeta = $seo->forPage($restricted, 'https://fluxnrg.com');
    expect($restrictedMeta->isPublic)->toBeFalse()
        ->and($restrictedMeta->robots)->toBe(RobotsDirective::NoIndexNoFollow);

    $sitemap = app(ListSitemapPagesQuery::class)('https://fluxnrg.com');
    expect($sitemap)->toHaveCount(2)
        ->and(array_map(static fn ($entry): string => $entry->url, $sitemap))
        ->toBe(['https://fluxnrg.com/', 'https://fluxnrg.com/kentucky']);
});
