<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreateRedirectInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\RedirectCreated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\DuplicatePathException;
use Studeo\Cms\Models\CmsRedirect;
use Studeo\Cms\Services\CmsValidationService;
use Studeo\Cms\Support\Paths;

final class CreateRedirectAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly CmsValidationService $validator,
    ) {}

    public function __invoke(CreateRedirectInput $input, string $actorId): CmsRedirect
    {
        $this->authorize($actorId, $input);
        $this->validator->validateCreateRedirect($input);

        return DB::transaction(fn (): CmsRedirect => $this->createWithinTransaction($input, $actorId));
    }

    private function authorize(string $actorId, CreateRedirectInput $input): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::RedirectManage, 'redirect', null, [
            'source_path' => $input->source_path,
        ]);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to create CMS redirects.');
        }
    }

    private function createWithinTransaction(CreateRedirectInput $input, string $actorId): CmsRedirect
    {
        $sourcePath = Paths::normalize($input->source_path);
        $this->ensureUniqueSource($sourcePath);

        $redirect = CmsRedirect::query()->create([
            'source_path' => $sourcePath,
            'target_url' => $input->target_url,
            'status_code' => $input->status_code,
            'is_active' => $input->is_active,
        ]);

        $this->dispatchCreatedEvent($redirect, $actorId);

        return $redirect->fresh() ?? $redirect;
    }

    private function ensureUniqueSource(string $sourcePath): void
    {
        if (CmsRedirect::query()->where('source_path', $sourcePath)->lockForUpdate()->exists()) {
            throw DuplicatePathException::forRedirectSource($sourcePath);
        }
    }

    private function dispatchCreatedEvent(CmsRedirect $redirect, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new RedirectCreated(
            redirectId: $redirect->id,
            sourcePath: $redirect->source_path,
            targetUrl: $redirect->target_url,
            statusCode: $redirect->status_code,
            actorId: $actorId,
        )));
    }
}
