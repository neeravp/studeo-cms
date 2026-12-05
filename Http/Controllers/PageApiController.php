<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Studeo\Cms\Actions\CreatePageAction;
use Studeo\Cms\Actions\DeletePageAction;
use Studeo\Cms\Actions\UpdatePageAction;
use Studeo\Cms\Data\CmsPageData;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Http\CmsActorContext;
use Studeo\Cms\Http\CmsResourceLocator;
use Studeo\Cms\Http\Requests\StorePageRequest;
use Studeo\Cms\Http\Requests\UpdatePageRequest;
use Studeo\Cms\Queries\GetPageByIdQuery;
use Studeo\Cms\Queries\ListPagesQuery;

final class PageApiController
{
    public function index(ListPagesQuery $query, CmsActorContext $actorContext): JsonResponse
    {
        return new JsonResponse(['data' => $query($actorContext->requireId())]);
    }

    public function show(int $page, GetPageByIdQuery $query, CmsActorContext $actorContext): JsonResponse
    {
        $found = $query($page, $actorContext->requireId());

        if ($found === null) {
            throw CmsNotFoundException::page($page);
        }

        return new JsonResponse(['data' => $found]);
    }

    public function store(
        StorePageRequest $request,
        CreatePageAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $created = $action($request->toInput(), $actorContext->requireId());

        return new JsonResponse(['data' => CmsPageData::fromModel($created)], 201);
    }

    public function update(
        int $page,
        UpdatePageRequest $request,
        CmsResourceLocator $locator,
        UpdatePageAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $updated = $action($locator->page($page), $request->toInput(), $actorContext->requireId());

        return new JsonResponse(['data' => CmsPageData::fromModel($updated)]);
    }

    public function destroy(
        int $page,
        CmsResourceLocator $locator,
        DeletePageAction $action,
        CmsActorContext $actorContext,
    ): Response {
        $action($locator->page($page), $actorContext->requireId());

        return new Response('', 204);
    }
}
