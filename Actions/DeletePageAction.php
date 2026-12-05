<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\PageDeleted;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\InvalidHierarchyException;
use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Services\CmsContentBridge;
use Studeo\Cms\Services\PageOrderingService;
use Studeo\Cms\Services\StructureFreezeGuard;

final class DeletePageAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly CmsContentBridge $contentBridge,
        private readonly StructureFreezeGuard $structureFreeze = new StructureFreezeGuard,
        private readonly PageOrderingService $ordering = new PageOrderingService,
    ) {}

    public function __invoke(CmsPage $page, string $actorId): bool
    {
        $this->authorize($actorId, $page);
        $this->structureFreeze->ensureCanDeletePage();

        return DB::transaction(fn (): bool => $this->deleteWithinTransaction($page, $actorId));
    }

    private function authorize(string $actorId, CmsPage $page): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::PageDelete, 'page', $page->id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to delete CMS pages.');
        }
    }

    private function deleteWithinTransaction(CmsPage $page, string $actorId): bool
    {
        $locked = CmsPage::query()->whereKey($page->id)->lockForUpdate()->first();

        if ($locked === null) {
            return false;
        }

        if ($this->hasChildren($locked->id)) {
            throw InvalidHierarchyException::hasChildren($locked->id);
        }

        $this->removeAndDispatch($locked, $actorId);

        return true;
    }

    private function hasChildren(int $pageId): bool
    {
        return CmsPage::query()->where('parent_id', $pageId)->lockForUpdate()->exists();
    }

    private function removeAndDispatch(CmsPage $locked, string $actorId): void
    {
        $pageId = $locked->id;
        $path = $locked->path;
        $parentId = $locked->parent_id;

        $this->contentBridge->deletePageDocuments($locked, $actorId);
        $locked->delete();
        $this->ordering->compactSiblings($parentId);

        DB::afterCommit(fn () => $this->events->dispatch(new PageDeleted(
            pageId: $pageId,
            path: $path,
            actorId: $actorId,
        )));
    }
}
