<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\CreateFragmentInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\FragmentCreated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\DuplicateKeyException;
use Studeo\Cms\Models\CmsFragment;
use Studeo\Cms\Services\CmsValidationService;
use Studeo\Cms\Services\StructureFreezeGuard;

final class CreateFragmentAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly CmsValidationService $validator,
        private readonly StructureFreezeGuard $structureFreeze = new StructureFreezeGuard,
    ) {}

    public function __invoke(CreateFragmentInput $input, string $actorId): CmsFragment
    {
        $this->authorize($actorId, $input);
        $this->structureFreeze->ensureCanCreateFragment();
        $this->validator->validateCreateFragment($input);

        return DB::transaction(fn (): CmsFragment => $this->createWithinTransaction($input, $actorId));
    }

    private function authorize(string $actorId, CreateFragmentInput $input): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::FragmentCreate, 'fragment', null, [
            'key' => $input->key,
        ]);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to create CMS fragments.');
        }
    }

    private function createWithinTransaction(CreateFragmentInput $input, string $actorId): CmsFragment
    {
        $this->ensureUniqueKey($input->key);

        $fragment = CmsFragment::query()->create([
            'key' => $input->key,
            'name' => $input->name,
            'description' => $input->description,
            'blueprint_key' => $input->blueprint_key,
            'is_enabled' => $input->is_enabled,
        ]);

        $this->dispatchCreatedEvent($fragment, $actorId);

        return $fragment;
    }

    private function ensureUniqueKey(string $key): void
    {
        if (CmsFragment::query()->where('key', $key)->lockForUpdate()->exists()) {
            throw DuplicateKeyException::forFragmentKey($key);
        }
    }

    private function dispatchCreatedEvent(CmsFragment $fragment, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new FragmentCreated(
            fragmentId: $fragment->id,
            key: $fragment->key,
            isEnabled: $fragment->is_enabled,
            actorId: $actorId,
        )));
    }
}
