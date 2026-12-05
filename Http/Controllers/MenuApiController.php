<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Studeo\Cms\Actions\CreateMenuAction;
use Studeo\Cms\Actions\DeleteMenuAction;
use Studeo\Cms\Actions\UpdateMenuAction;
use Studeo\Cms\Data\CmsMenuData;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Http\CmsActorContext;
use Studeo\Cms\Http\CmsResourceLocator;
use Studeo\Cms\Http\Requests\StoreMenuRequest;
use Studeo\Cms\Http\Requests\UpdateMenuRequest;
use Studeo\Cms\Queries\GetMenuByIdQuery;
use Studeo\Cms\Queries\ListMenusQuery;

final class MenuApiController
{
    public function index(ListMenusQuery $query, CmsActorContext $actorContext): JsonResponse
    {
        return new JsonResponse(['data' => $query($actorContext->requireId())]);
    }

    public function show(int $menu, GetMenuByIdQuery $query, CmsActorContext $actorContext): JsonResponse
    {
        $found = $query($menu, $actorContext->requireId());

        if ($found === null) {
            throw CmsNotFoundException::menu($menu);
        }

        return new JsonResponse(['data' => $found]);
    }

    public function store(
        StoreMenuRequest $request,
        CreateMenuAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $created = $action($request->toInput(), $actorContext->requireId());

        return new JsonResponse(['data' => CmsMenuData::fromModel($created)], 201);
    }

    public function update(
        int $menu,
        UpdateMenuRequest $request,
        CmsResourceLocator $locator,
        UpdateMenuAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $updated = $action($locator->menu($menu), $request->toInput(), $actorContext->requireId());

        return new JsonResponse(['data' => CmsMenuData::fromModel($updated->load('items'))]);
    }

    public function destroy(
        int $menu,
        CmsResourceLocator $locator,
        DeleteMenuAction $action,
        CmsActorContext $actorContext,
    ): Response {
        $action($locator->menu($menu), $actorContext->requireId());

        return new Response('', 204);
    }
}
