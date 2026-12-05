<?php

declare(strict_types=1);

namespace Studeo\Cms\Enums;

enum RouteResolutionStatus: string
{
    case Page = 'page';
    case Redirect = 'redirect';
    case Unauthorized = 'unauthorized';
    case NotFound = 'not_found';
}
