<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\ReorderPagesInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\PagesReordered;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Services\PageOrderingService;

final class ReorderPagesAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly PageOrderingService $ordering = new PageOrderingService,
    ) {}

    public function __invoke(ReorderPagesInput $input, string $actorId): bool
    {
        $this->authorize($actorId, $input);

        return DB::transaction(fn (): bool => $this->reorderWithinTransaction($input, $actorId));
    }

    private function authorize(string $actorId, ReorderPagesInput $input): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::PageUpdate, 'page', null, [
            'parent_id' => $input->parent_id,
        ]);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to reorder CMS pages.');
        }
    }

    private function reorderWithinTransaction(ReorderPagesInput $input, string $actorId): bool
    {
        $changed = $this->ordering->reorderSiblings($input->parent_id, $input->page_ids);

        if ($changed) {
            DB::afterCommit(fn () => $this->events->dispatch(new PagesReordered(
                parentId: $input->parent_id,
                pageIds: $input->page_ids,
                actorId: $actorId,
            )));
        }

        return $changed;
    }
}
