<?php

declare(strict_types=1);

namespace Studeo\Cms\Exceptions;

final class CmsNotFoundException extends CmsException
{
    public static function page(int|string $identifier): self
    {
        return new self("CMS page [{$identifier}] was not found.");
    }

    public static function parentPage(int $parentId): self
    {
        return new self("Parent CMS page [{$parentId}] was not found.");
    }

    public static function fragment(int|string $identifier): self
    {
        return new self("CMS fragment [{$identifier}] was not found.");
    }

    public static function redirect(int $id): self
    {
        return new self("CMS redirect [{$id}] was not found.");
    }

    public static function menu(int|string $identifier): self
    {
        return new self("CMS menu [{$identifier}] was not found.");
    }

    public static function menuItem(int $id): self
    {
        return new self("CMS menu item [{$id}] was not found.");
    }
}
