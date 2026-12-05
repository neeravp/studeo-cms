<?php

declare(strict_types=1);

namespace Studeo\Cms\Tests\Support;

use Studeo\Cms\Contracts\CmsAuthorizationContext;
use Studeo\Cms\Contracts\CmsAuthorizer;

final class AllowAllCmsAuthorizer implements CmsAuthorizer
{
    public function allows(CmsAuthorizationContext $context): bool
    {
        return true;
    }
}
