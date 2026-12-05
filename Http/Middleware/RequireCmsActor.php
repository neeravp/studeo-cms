<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Studeo\Cms\Http\CmsActorContext;
use Studeo\Cms\Http\CmsExceptionResponder;
use Symfony\Component\HttpFoundation\Response;

final class RequireCmsActor
{
    public function __construct(
        private readonly CmsActorContext $actorContext,
        private readonly CmsExceptionResponder $responder,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->actorContext->isAuthenticated()) {
            return $this->responder->unauthenticated();
        }

        return $next($request);
    }
}
