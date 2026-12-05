<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Events\PageUnpublished;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Models\CmsPage;

final class UnpublishPageAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
    ) {}

    public function __invoke(CmsPage $page, string $actorId): CmsPage
    {
        $this->authorize($actorId, $page);

        return DB::transaction(fn (): CmsPage => $this->unpublishWithinTransaction($page, $actorId));
    }

    private function authorize(string $actorId, CmsPage $page): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::PagePublish, 'page', $page->id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to unpublish CMS pages.');
        }
    }

    private function unpublishWithinTransaction(CmsPage $page, string $actorId): CmsPage
    {
        $locked = CmsPage::query()->whereKey($page->id)->lockForUpdate()->first();

        if ($locked === null) {
            throw CmsNotFoundException::page($page->id);
        }

        $locked->forceFill([
            'status' => CmsPageStatus::Draft->value,
        ])->save();

        $this->dispatchUnpublishedEvent($locked, $actorId);

        return $locked->fresh() ?? $locked;
    }

    private function dispatchUnpublishedEvent(CmsPage $page, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new PageUnpublished(
            pageId: $page->id,
            path: $page->path,
            actorId: $actorId,
        )));
    }
}
