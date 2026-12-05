<?php

declare(strict_types=1);

namespace Studeo\Cms\Enums;

enum MenuTarget: string
{
    case Self = '_self';
    case Blank = '_blank';
}
