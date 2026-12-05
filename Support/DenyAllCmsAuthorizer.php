<?php

declare(strict_types=1);

namespace Studeo\Cms\Support;

use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;

final class DenyAllCmsAuthorizer implements CmsAuthorizer
{
    public function allows(CmsAuthorizationContext $context): bool
    {
        return false;
    }
}
