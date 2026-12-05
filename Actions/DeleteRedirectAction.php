<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\RedirectDeleted;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Models\CmsRedirect;

final class DeleteRedirectAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
    ) {}

    public function __invoke(CmsRedirect $redirect, string $actorId): bool
    {
        $this->authorize($actorId, $redirect);

        return DB::transaction(fn (): bool => $this->deleteWithinTransaction($redirect, $actorId));
    }

    private function authorize(string $actorId, CmsRedirect $redirect): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::RedirectManage, 'redirect', $redirect->id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to delete CMS redirects.');
        }
    }

    private function deleteWithinTransaction(CmsRedirect $redirect, string $actorId): bool
    {
        $locked = CmsRedirect::query()->whereKey($redirect->id)->lockForUpdate()->first();

        if ($locked === null) {
            return false;
        }

        $redirectId = $locked->id;
        $sourcePath = $locked->source_path;
        $locked->delete();

        $this->dispatchDeletedEvent($redirectId, $sourcePath, $actorId);

        return true;
    }

    private function dispatchDeletedEvent(int $redirectId, string $sourcePath, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new RedirectDeleted(
            redirectId: $redirectId,
            sourcePath: $sourcePath,
            actorId: $actorId,
        )));
    }
}
