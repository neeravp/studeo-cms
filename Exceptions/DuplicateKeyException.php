<?php

declare(strict_types=1);

namespace Studeo\Cms\Exceptions;

final class DuplicateKeyException extends CmsException
{
    public static function forFragmentKey(string $key): self
    {
        return new self("A CMS fragment with key [{$key}] already exists.");
    }

    public static function forMenuKey(string $key): self
    {
        return new self("A CMS menu with key [{$key}] already exists.");
    }
}
