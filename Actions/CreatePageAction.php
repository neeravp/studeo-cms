<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreatePageInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Events\PageCreated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Services\CmsValidationService;
use Studeo\Cms\Services\PageOrderingService;
use Studeo\Cms\Services\PagePathResolver;
use Studeo\Cms\Services\RedirectSyncService;
use Studeo\Cms\Services\StructureFreezeGuard;

final class CreatePageAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly CmsValidationService $validator,
        private readonly PagePathResolver $paths,
        private readonly RedirectSyncService $redirects,
        private readonly StructureFreezeGuard $structureFreeze = new StructureFreezeGuard,
        private readonly PageOrderingService $ordering = new PageOrderingService,
    ) {}

    public function __invoke(CreatePageInput $input, string $actorId): CmsPage
    {
        $this->authorize($actorId, $input);
        $this->structureFreeze->ensureCanCreatePage();
        $this->validator->validateCreatePage($input);

        return DB::transaction(fn (): CmsPage => $this->createWithinTransaction($input, $actorId));
    }

    private function authorize(string $actorId, CreatePageInput $input): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::PageCreate, 'page', null, [
            'slug' => $input->slug,
            'is_home' => $input->is_home,
        ]);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to create CMS pages.');
        }
    }

    private function createWithinTransaction(CreatePageInput $input, string $actorId): CmsPage
    {
        $path = $this->paths->resolvePath($input->parent_id, $input->slug, $input->is_home);

        if ($input->is_home) {
            $this->paths->ensureSingleHomeAvailable();
        }

        $this->paths->ensurePathAvailable($path);
        $this->redirects->removeConflictingRedirect($path);

        $position = $input->position ?? $this->ordering->nextPosition($input->parent_id);
        $page = $this->persistPage($input, $path, $position);
        $this->dispatchCreatedEvent($page, $actorId);

        return $page;
    }

    private function persistPage(CreatePageInput $input, string $path, int $position): CmsPage
    {
        return CmsPage::query()->create([
            'parent_id' => $input->parent_id,
            'slug' => $input->slug,
            'path' => $path,
            'is_home' => $input->is_home,
            'title' => $input->title,
            'subtitle' => $input->subtitle,
            'template' => $input->template,
            'blueprint_key' => $input->blueprint_key,
            'status' => $input->status->value,
            'visibility' => $input->visibility->value,
            'access_policy_key' => $input->access_policy_key,
            'unauthorized_redirect' => $input->unauthorized_redirect,
            'position' => $position,
            'is_in_sitemap' => $input->is_in_sitemap,
            'published_at' => $this->resolvePublishedAt($input),
            'unpublished_at' => $input->unpublished_at,
            'seo_title' => $input->seo_title,
            'seo_description' => $input->seo_description,
            'seo_robots' => $input->seo_robots,
            'og_image_url' => $input->og_image_url,
            'og_image_alt' => $input->og_image_alt,
        ]);
    }

    private function resolvePublishedAt(CreatePageInput $input): mixed
    {
        if ($input->published_at !== null) {
            return $input->published_at;
        }

        return $input->status === CmsPageStatus::Published ? now() : null;
    }

    private function dispatchCreatedEvent(CmsPage $page, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new PageCreated(
            pageId: $page->id,
            slug: $page->slug,
            path: $page->path,
            isHome: $page->is_home,
            status: $page->status,
            visibility: $page->visibility,
            actorId: $actorId,
        )));
    }
}
