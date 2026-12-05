<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Studeo\Cms\Actions\PublishPageAction;
use Studeo\Cms\Actions\ReorderPagesAction;
use Studeo\Cms\Actions\UnpublishPageAction;
use Studeo\Cms\Data\CmsPageData;
use Studeo\Cms\Http\CmsActorContext;
use Studeo\Cms\Http\CmsResourceLocator;
use Studeo\Cms\Http\Requests\ReorderPagesRequest;

final class PageLifecycleApiController
{
    public function publish(
        int $page,
        CmsResourceLocator $locator,
        PublishPageAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $published = $action($locator->page($page), $actorContext->requireId());

        return new JsonResponse(['data' => CmsPageData::fromModel($published)]);
    }

    public function unpublish(
        int $page,
        CmsResourceLocator $locator,
        UnpublishPageAction $action,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $unpublished = $action($locator->page($page), $actorContext->requireId());

        return new JsonResponse(['data' => CmsPageData::fromModel($unpublished)]);
    }

    public function reorder(
        ReorderPagesRequest $request,
        ReorderPagesAction $action,
        CmsActorContext $actorContext,
    ): Response {
        $action($request->toInput(), $actorContext->requireId());

        return new Response('', 204);
    }
}
