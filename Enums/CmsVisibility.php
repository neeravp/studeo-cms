<?php

declare(strict_types=1);

namespace Studeo\Cms\Enums;

enum CmsVisibility: string
{
    case Public = 'public';
    case Authenticated = 'authenticated';
    case Restricted = 'restricted';
}
