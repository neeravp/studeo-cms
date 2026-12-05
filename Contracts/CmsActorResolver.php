<?php

declare(strict_types=1);

namespace Studeo\Cms\Contracts;

interface CmsActorResolver
{
    public function resolveActorId(): ?string;
}
