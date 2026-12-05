<?php

declare(strict_types=1);

namespace Studeo\Cms\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Data\UpdateFragmentInput;
use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Events\FragmentUpdated;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Exceptions\DuplicateKeyException;
use Studeo\Cms\Models\CmsFragment;
use Studeo\Cms\Services\CmsValidationService;
use Studeo\Cms\Services\StructureFreezeGuard;

final class UpdateFragmentAction
{
    public function __construct(
        private readonly CmsAuthorizer $authorizer,
        private readonly Dispatcher $events,
        private readonly CmsValidationService $validator,
        private readonly StructureFreezeGuard $structureFreeze = new StructureFreezeGuard,
    ) {}

    public function __invoke(CmsFragment $fragment, UpdateFragmentInput $input, string $actorId): CmsFragment
    {
        $this->authorize($actorId, $fragment);
        $this->validator->validateUpdateFragment($input);

        return DB::transaction(fn (): CmsFragment => $this->updateWithinTransaction($fragment, $input, $actorId));
    }

    private function authorize(string $actorId, CmsFragment $fragment): void
    {
        $context = new CmsAuthorizationContext($actorId, CmsAbility::FragmentUpdate, 'fragment', $fragment->id);

        if (! $this->authorizer->allows($context)) {
            throw CmsAuthorizationException::denied('You are not authorized to update CMS fragments.');
        }
    }

    private function updateWithinTransaction(CmsFragment $fragment, UpdateFragmentInput $input, string $actorId): CmsFragment
    {
        $locked = CmsFragment::query()->whereKey($fragment->id)->lockForUpdate()->first();

        if ($locked === null) {
            throw CmsNotFoundException::fragment($fragment->id);
        }

        $this->structureFreeze->ensureCanUpdateFragmentStructure($locked, $input);

        $key = $input->has('key') ? (string) $input->key : $locked->key;
        $this->ensureUniqueKey($key, $locked->id);

        $locked->forceFill($this->buildAttributes($locked, $input, $key))->save();
        $this->dispatchUpdatedEvent($locked, $actorId);

        return $locked->fresh() ?? $locked;
    }

    private function ensureUniqueKey(string $key, int $ignoreId): void
    {
        $exists = CmsFragment::query()
            ->where('key', $key)
            ->where('id', '!=', $ignoreId)
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            throw DuplicateKeyException::forFragmentKey($key);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAttributes(CmsFragment $locked, UpdateFragmentInput $input, string $key): array
    {
        return [
            'key' => $key,
            'name' => $input->has('name') ? (string) $input->name : $locked->name,
            'description' => $input->has('description') ? $input->description : $locked->description,
            'blueprint_key' => $input->has('blueprint_key') ? $input->blueprint_key : $locked->blueprint_key,
            'is_enabled' => $input->has('is_enabled') ? (bool) ($input->is_enabled ?? $locked->is_enabled) : $locked->is_enabled,
        ];
    }

    private function dispatchUpdatedEvent(CmsFragment $fragment, string $actorId): void
    {
        DB::afterCommit(fn () => $this->events->dispatch(new FragmentUpdated(
            fragmentId: $fragment->id,
            key: $fragment->key,
            isEnabled: $fragment->is_enabled,
            actorId: $actorId,
        )));
    }
}
