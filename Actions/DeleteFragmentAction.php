<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\FragmentDeleted;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsFragment;
use Studeo\Cms\Services\CmsContentBridge;
use Studeo\Cms\Services\StructureFreezeGuard;

final class DeleteFragmentAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly CmsContentBridge $contentBridge,
        private readonly StructureFreezeGuard $structureFreeze = new StructureFreezeGuard,
    ) {}

    public function __invoke(CmsFragment $fragment, string $actorId): bool
    {
        $this->authorize($actorId, $fragment);
        $this->structureFreeze->ensureCanDeleteFragment();

        return DB::transaction(fn (): bool => $this->deleteWithinTransaction($fragment, $actorId));
    }

    private function authorize(string $actorId, CmsFragment $fragment): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::FragmentDelete, 'fragment', $fragment->id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to delete CMS fragments.');
        }
    }

    private function deleteWithinTransaction(CmsFragment $fragment, string $actorId): bool
    {
        $locked = CmsFragment::query()->whereKey($fragment->id)->lockForUpdate()->first();

        if ($locked === null) {
            return false;
        }

        $fragmentId = $locked->id;
        $key = $locked->key;

        $this->contentBridge->deleteFragmentDocuments($locked, $actorId);
        $locked->delete();
        $this->dispatchDeletedEvent($fragmentId, $key, $actorId);

        return true;
    }

    private function dispatchDeletedEvent(int $fragmentId, string $key, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new FragmentDeleted(
            fragmentId: $fragmentId,
            key: $key,
            actorId: $actorId,
        )));
    }
}
