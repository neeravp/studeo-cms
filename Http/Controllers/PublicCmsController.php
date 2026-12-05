<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Studeo\Cms\Http\CmsActorContext;
use Studeo\Cms\Http\CmsExceptionResponder;
use Studeo\Cms\Queries\GetFragmentByKeyQuery;
use Studeo\Cms\Queries\GetMenuByKeyQuery;
use Studeo\Cms\Queries\ListSitemapPagesQuery;
use Studeo\Cms\Queries\ResolvePublicRouteQuery;

final class PublicCmsController
{
    public function resolve(
        Request $request,
        ResolvePublicRouteQuery $query,
        CmsActorContext $actorContext,
    ): JsonResponse {
        $rawPath = $request->query('path', '');
        $path = is_string($rawPath) ? $rawPath : '';

        return new JsonResponse(['data' => $query($path, $actorContext->id())]);
    }

    public function sitemap(Request $request, ListSitemapPagesQuery $query): JsonResponse
    {
        $baseUrl = $this->nullableQueryString($request, 'base_url');
        $pathPrefix = $this->nullableQueryString($request, 'path_prefix');

        return new JsonResponse(['data' => $query($baseUrl, $pathPrefix)]);
    }

    public function fragment(
        string $key,
        GetFragmentByKeyQuery $query,
        CmsExceptionResponder $responder,
    ): JsonResponse {
        $resolved = $query($key);

        if ($resolved === null) {
            return $responder->notFound("CMS fragment [{$key}] was not found.");
        }

        return new JsonResponse(['data' => $resolved]);
    }

    public function menu(
        string $key,
        GetMenuByKeyQuery $query,
        CmsActorContext $actorContext,
        CmsExceptionResponder $responder,
    ): JsonResponse {
        $resolved = $query($key, $actorContext->id());

        if ($resolved === null) {
            return $responder->notFound("CMS menu [{$key}] was not found.");
        }

        return new JsonResponse(['data' => $resolved]);
    }

    private function nullableQueryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
