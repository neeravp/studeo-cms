<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Events\PagePublished;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Models\CmsPage;

final class PublishPageAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
    ) {}

    public function __invoke(CmsPage $page, string $actorId, ?CarbonInterface $publishedAt = null): CmsPage
    {
        $this->authorize($actorId, $page);

        return DB::transaction(fn (): CmsPage => $this->publishWithinTransaction($page, $actorId, $publishedAt));
    }

    private function authorize(string $actorId, CmsPage $page): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::PagePublish, 'page', $page->id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to publish CMS pages.');
        }
    }

    private function publishWithinTransaction(CmsPage $page, string $actorId, ?CarbonInterface $publishedAt): CmsPage
    {
        $locked = CmsPage::query()->whereKey($page->id)->lockForUpdate()->first();

        if ($locked === null) {
            throw CmsNotFoundException::page($page->id);
        }

        $effectiveAt = $publishedAt ?? $locked->published_at ?? now();

        $locked->forceFill([
            'status' => CmsPageStatus::Published->value,
            'published_at' => $effectiveAt,
        ])->save();

        $this->dispatchPublishedEvent($locked, $actorId);

        return $locked->fresh() ?? $locked;
    }

    private function dispatchPublishedEvent(CmsPage $page, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new PagePublished(
            pageId: $page->id,
            path: $page->path,
            publishedAt: $page->published_at?->toIso8601String(),
            actorId: $actorId,
        )));
    }
}
