<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as LaravelResponse;
use Studeo\Cms\Exceptions\CmsException;
use Studeo\Cms\Http\CmsExceptionResponder;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class HandleCmsExceptions
{
    public function __construct(
        private readonly CmsExceptionResponder $responder,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $response = $next($request);
        } catch (CmsException $exception) {
            return $this->responder->fromCmsException($exception);
        } catch (AuthorizationException $exception) {
            return $this->responder->fromAuthorizationException($exception);
        }

        return $this->mapResponseException($response) ?? $response;
    }

    private function mapResponseException(Response $response): ?Response
    {
        $exception = $this->extractException($response);

        if ($exception instanceof CmsException) {
            return $this->responder->fromCmsException($exception);
        }

        if ($exception instanceof AuthorizationException) {
            return $this->responder->fromAuthorizationException($exception);
        }

        return null;
    }

    private function extractException(Response $response): ?Throwable
    {
        if (! $this->isLaravelResponse($response)) {
            return null;
        }

        /** @var LaravelResponse|JsonResponse $response */
        return $response->exception;
    }

    private function isLaravelResponse(Response $response): bool
    {
        return $response instanceof LaravelResponse || $response instanceof JsonResponse;
    }
}
