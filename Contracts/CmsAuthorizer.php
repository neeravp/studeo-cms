<?php

declare(strict_types=1);

namespace Studeo\Cms\Contracts;

interface CmsAuthorizer
{
    public function allows(CmsAuthorizationContext $context): bool;
}
