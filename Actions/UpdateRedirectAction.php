<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\UpdateRedirectInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\RedirectUpdated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Exceptions\DuplicatePathException;
use Studeo\Cms\Models\CmsRedirect;
use Studeo\Cms\Services\CmsValidationService;
use Studeo\Cms\Support\Paths;

final class UpdateRedirectAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly CmsValidationService $validator,
    ) {}

    public function __invoke(CmsRedirect $redirect, UpdateRedirectInput $input, string $actorId): CmsRedirect
    {
        $this->authorize($actorId, $redirect);

        return DB::transaction(fn (): CmsRedirect => $this->updateWithinTransaction($redirect, $input, $actorId));
    }

    private function authorize(string $actorId, CmsRedirect $redirect): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::RedirectManage, 'redirect', $redirect->id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to update CMS redirects.');
        }
    }

    private function updateWithinTransaction(CmsRedirect $redirect, UpdateRedirectInput $input, string $actorId): CmsRedirect
    {
        $locked = CmsRedirect::query()->whereKey($redirect->id)->lockForUpdate()->first();

        if ($locked === null) {
            throw CmsNotFoundException::redirect($redirect->id);
        }

        $attributes = $this->resolveUpdatedAttributes($locked, $input);
        $this->validator->validateUpdateRedirect($input, $attributes['source_path'], $attributes['target_url'], $attributes['status_code']);
        $this->ensureUniqueSource($attributes['source_path'], $locked->id);

        $locked->forceFill($attributes)->save();
        $this->dispatchUpdatedEvent($locked, $actorId);

        return $locked->fresh() ?? $locked;
    }

    /**
     * @return array{source_path: string, target_url: string, status_code: int, is_active: bool}
     */
    private function resolveUpdatedAttributes(CmsRedirect $locked, UpdateRedirectInput $input): array
    {
        return [
            'source_path' => $this->resolveSourcePath($locked, $input),
            'target_url' => $input->has('target_url') ? (string) $input->target_url : $locked->target_url,
            'status_code' => $input->has('status_code') ? (int) ($input->status_code ?? $locked->status_code) : $locked->status_code,
            'is_active' => $input->has('is_active') ? (bool) ($input->is_active ?? $locked->is_active) : $locked->is_active,
        ];
    }

    private function resolveSourcePath(CmsRedirect $locked, UpdateRedirectInput $input): string
    {
        $raw = $input->has('source_path') ? (string) $input->source_path : $locked->source_path;

        return Paths::normalize($raw);
    }

    private function ensureUniqueSource(string $sourcePath, int $ignoreId): void
    {
        $exists = CmsRedirect::query()
            ->where('source_path', $sourcePath)
            ->where('id', '!=', $ignoreId)
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            throw DuplicatePathException::forRedirectSource($sourcePath);
        }
    }

    private function dispatchUpdatedEvent(CmsRedirect $redirect, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new RedirectUpdated(
            redirectId: $redirect->id,
            sourcePath: $redirect->source_path,
            targetUrl: $redirect->target_url,
            statusCode: $redirect->status_code,
            isActive: $redirect->is_active,
            actorId: $actorId,
        )));
    }
}
