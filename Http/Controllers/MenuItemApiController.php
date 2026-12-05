<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Studeo\Cms\Actions\CreateMenuItemAction;
use Studeo\Cms\Actions\DeleteMenuItemAction;
use Studeo\Cms\Actions\ReorderMenuItemsAction;
use Studeo\Cms\Actions\UpdateMenuItemAction;
use Studeo\Cms\Data\CmsMenuItemData;
use Studeo\Cms\Http\CmsActorContext;
use Studeo\Cms\Http\CmsResourceLocator;
use Studeo\Cms\Http\Requests\ReorderMenuItemsRequest;
use Studeo\Cms\Http\Requests\StoreMenuItemRequest;
use Studeo\Cms\Http\Requests\UpdateMenuItemRequest;

final class MenuItemApiController
{
    public function store(
        int $menu,
        StoreMenuItemRequest $request,
        CreateMenuItemAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $created = $action($request->toInput($menu), $actorContext->requireId());

        return new JsonResponse(['data' => CmsMenuItemData::fromModel($created)], 201);
    }

    public function update(
        int $item,
        UpdateMenuItemRequest $request,
        CmsResourceLocator $locator,
        UpdateMenuItemAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $updated = $action($locator->menuItem($item), $request->toInput(), $actorContext->requireId());

        return new JsonResponse(['data' => CmsMenuItemData::fromModel($updated)]);
    }

    public function reorder(
        int $menu,
        ReorderMenuItemsRequest $request,
        ReorderMenuItemsAction $action,
        CmsActorContext $actorContext,
    ): Response {
        $action($request->toInput($menu), $actorContext->requireId());

        return new Response('', 204);
    }

    public function destroy(
        int $item,
        CmsResourceLocator $locator,
        DeleteMenuItemAction $action,
        CmsActorContext $actorContext,
    ): Response {
        $action($locator->menuItem($item), $actorContext->requireId());

        return new Response('', 204);
    }
}
