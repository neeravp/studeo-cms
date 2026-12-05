<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Studeo\Cms\Actions\CreateRedirectAction;
use Studeo\Cms\Actions\DeleteRedirectAction;
use Studeo\Cms\Actions\UpdateRedirectAction;
use Studeo\Cms\Data\CmsRedirectData;
use Studeo\Cms\Http\CmsActorContext;
use Studeo\Cms\Http\CmsResourceLocator;
use Studeo\Cms\Http\Requests\StoreRedirectRequest;
use Studeo\Cms\Http\Requests\UpdateRedirectRequest;
use Studeo\Cms\Queries\ListRedirectsQuery;

final class RedirectApiController
{
    public function index(ListRedirectsQuery $query, CmsActorContext $actorContext): JsonResponse
    {
        return new JsonResponse(['data' => $query($actorContext->requireId())]);
    }

    public function store(
        StoreRedirectRequest $request,
        CreateRedirectAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $created = $action($request->toInput(), $actorContext->requireId());

        return new JsonResponse(['data' => CmsRedirectData::fromModel($created)], 201);
    }

    public function update(
        int $redirect,
        UpdateRedirectRequest $request,
        CmsResourceLocator $locator,
        UpdateRedirectAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $updated = $action($locator->redirect($redirect), $request->toInput(), $actorContext->requireId());

        return new JsonResponse(['data' => CmsRedirectData::fromModel($updated)]);
    }

    public function destroy(
        int $redirect,
        CmsResourceLocator $locator,
        DeleteRedirectAction $action,
        CmsActorContext $actorContext,
    ): Response {
        $action($locator->redirect($redirect), $actorContext->requireId());

        return new Response('', 204);
    }
}
