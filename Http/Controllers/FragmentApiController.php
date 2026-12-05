<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Studeo\Cms\Actions\CreateFragmentAction;
use Studeo\Cms\Actions\DeleteFragmentAction;
use Studeo\Cms\Actions\UpdateFragmentAction;
use Studeo\Cms\Data\CmsFragmentData;
use Studeo\Cms\Http\CmsActorContext;
use Studeo\Cms\Http\CmsResourceLocator;
use Studeo\Cms\Http\Requests\StoreFragmentRequest;
use Studeo\Cms\Http\Requests\UpdateFragmentRequest;
use Studeo\Cms\Queries\ListFragmentsQuery;

final class FragmentApiController
{
    public function index(ListFragmentsQuery $query, CmsActorContext $actorContext): JsonResponse
    {
        return new JsonResponse(['data' => $query($actorContext->requireId())]);
    }

    public function store(
        StoreFragmentRequest $request,
        CreateFragmentAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $created = $action($request->toInput(), $actorContext->requireId());

        return new JsonResponse(['data' => CmsFragmentData::fromModel($created)], 201);
    }

    public function update(
        int $fragment,
        UpdateFragmentRequest $request,
        CmsResourceLocator $locator,
        UpdateFragmentAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $updated = $action($locator->fragment($fragment), $request->toInput(), $actorContext->requireId());

        return new JsonResponse(['data' => CmsFragmentData::fromModel($updated)]);
    }

    public function destroy(
        int $fragment,
        CmsResourceLocator $locator,
        DeleteFragmentAction $action,
        CmsActorContext $actorContext,
    ): Response {
        $action($locator->fragment($fragment), $actorContext->requireId());

        return new Response('', 204);
    }
}
