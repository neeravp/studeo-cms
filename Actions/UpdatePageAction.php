<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\UpdatePageInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\PageUpdated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Services\CmsValidationService;
use Studeo\Cms\Services\PageOrderingService;
use Studeo\Cms\Services\PagePathResolver;
use Studeo\Cms\Services\RedirectSyncService;
use Studeo\Cms\Services\StructureFreezeGuard;

final class UpdatePageAction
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

    public function __invoke(CmsPage $page, UpdatePageInput $input, string $actorId): CmsPage
    {
        $this->authorize($actorId, $page);
        $this->validator->validateUpdatePage($input);

        return DB::transaction(fn (): CmsPage => $this->updateWithinTransaction($page, $input, $actorId));
    }

    private function authorize(string $actorId, CmsPage $page): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::PageUpdate, 'page', $page->id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to update CMS pages.');
        }
    }

    private function updateWithinTransaction(CmsPage $page, UpdatePageInput $input, string $actorId): CmsPage
    {
        $locked = $this->lockForUpdate($page->id, $input);
        $previousPath = $locked->path;
        $previousParentId = $locked->parent_id;
        $attributes = $this->buildAttributes($locked, $input);
        $locked->forceFill($attributes)->save();

        $this->syncAfterSave($locked, $previousPath, $previousParentId);
        $this->dispatchUpdatedEvent($locked, $previousPath, $actorId);

        return $locked->fresh() ?? $locked;
    }

    private function lockForUpdate(int $pageId, UpdatePageInput $input): CmsPage
    {
        $locked = CmsPage::query()->whereKey($pageId)->lockForUpdate()->first();

        if ($locked === null) {
            throw CmsNotFoundException::page($pageId);
        }

        $this->structureFreeze->ensureCanUpdatePageStructure($locked, $input);

        return $locked;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAttributes(CmsPage $locked, UpdatePageInput $input): array
    {
        $isHome = $input->has('is_home') ? (bool) $input->is_home : $locked->is_home;
        $parentId = $input->has('parent_id') ? $input->parent_id : $locked->parent_id;
        $slug = $input->has('slug') ? (string) $input->slug : $locked->slug;

        $newPath = $this->paths->resolvePath($parentId, $slug, $isHome, $locked->id);

        if ($isHome) {
            $this->paths->ensureSingleHomeAvailable($locked->id);
        }

        $this->paths->ensurePathAvailable($newPath, $locked->id);

        return $this->collectUpdatedColumns($locked, $input, $parentId, $slug, $newPath, $isHome);
    }

    /**
     * @return array<string, mixed>
     */
    private function collectUpdatedColumns(
        CmsPage $locked,
        UpdatePageInput $input,
        ?int $parentId,
        string $slug,
        string $newPath,
        bool $isHome,
    ): array {
        $attributes = [
            'parent_id' => $parentId,
            'slug' => $slug,
            'path' => $newPath,
            'is_home' => $isHome,
        ];

        if ($this->shouldAppendOnReparent($locked, $input, $parentId)) {
            $attributes['position'] = $this->ordering->nextPosition($parentId);
        }

        $optional = [
            'title', 'subtitle', 'template', 'blueprint_key', 'access_policy_key',
            'unauthorized_redirect', 'position', 'is_in_sitemap', 'published_at',
            'unpublished_at', 'seo_title', 'seo_description', 'seo_robots',
            'og_image_url', 'og_image_alt', 'status', 'visibility',
        ];

        foreach ($optional as $field) {
            $this->applyOptionalField($attributes, $input, $field, $locked->getAttribute($field));
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function applyOptionalField(array &$attributes, UpdatePageInput $input, string $field, mixed $current): void
    {
        if (! $input->has($field)) {
            return;
        }

        $value = $input->{$field};

        if ($value instanceof \BackedEnum) {
            $attributes[$field] = $value->value;

            return;
        }

        $attributes[$field] = $this->resolveNonEnumFieldValue($field, $value, $current);
    }

    private function resolveNonEnumFieldValue(string $field, mixed $value, mixed $current): mixed
    {
        if ($value !== null) {
            return $value;
        }

        return $this->isNonNullableColumn($field) ? $current : null;
    }

    private function isNonNullableColumn(string $field): bool
    {
        return $field === 'position' || $field === 'is_in_sitemap';
    }

    private function shouldAppendOnReparent(CmsPage $locked, UpdatePageInput $input, ?int $parentId): bool
    {
        return $parentId !== $locked->parent_id && ! $input->has('position');
    }

    private function syncAfterSave(CmsPage $locked, string $previousPath, ?int $previousParentId): void
    {
        if ($locked->parent_id !== $previousParentId) {
            $this->ordering->compactSiblings($previousParentId);
        }

        if ($locked->path === $previousPath) {
            return;
        }

        $this->redirects->removeConflictingRedirect($locked->path);
        $this->redirects->recordSlugChangeRedirect($locked, $previousPath, $locked->path);
        $this->paths->syncDescendantPaths($locked);
    }

    private function dispatchUpdatedEvent(CmsPage $page, string $previousPath, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new PageUpdated(
            pageId: $page->id,
            previousPath: $previousPath,
            path: $page->path,
            status: $page->status,
            visibility: $page->visibility,
            actorId: $actorId,
        )));
    }
}
