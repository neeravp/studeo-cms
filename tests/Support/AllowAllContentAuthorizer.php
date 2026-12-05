<?php

declare(strict_types=1);

namespace Studeo\Cms\Tests\Support;

use Studeo\Content\Contracts\ContentAuthorizationContext;
use Studeo\Content\Contracts\ContentAuthorizer;

final class AllowAllContentAuthorizer implements ContentAuthorizer
{
    public function allows(ContentAuthorizationContext $context): bool
    {
        return true;
    }
}
