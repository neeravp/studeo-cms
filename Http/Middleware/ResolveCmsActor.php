<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Studeo\Cms\Contracts\CmsActorResolver;
use Studeo\Cms\Http\CmsActorContext;
use Symfony\Component\HttpFoundation\Response;

final class ResolveCmsActor
{
    public function __construct(
        private readonly CmsActorResolver $resolver,
        private readonly CmsActorContext $actorContext,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->actorContext->set($this->resolver->resolveActorId());

        return $next($request);
    }
}
