<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Studeo\Cms\Cms;
use Studeo\Cms\Http\CmsExceptionResponder;
use Symfony\Component\HttpFoundation\Response;

final class RequireMenusEnabled
{
    public function __construct(
        private readonly CmsExceptionResponder $responder,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Cms::areMenusEnabled()) {
            return $this->responder->notFound('CMS menus are disabled.');
        }

        return $next($request);
    }
}
