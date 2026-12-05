<?php

declare(strict_types=1);

namespace Studeo\Cms\Exceptions;

final class InvalidHierarchyException extends CmsException
{
    public static function cycle(int $pageId, int $parentId): self
    {
        return new self("Setting parent [{$parentId}] on page [{$pageId}] would create a hierarchy cycle.");
    }

    public static function homeCannotHaveParent(): self
    {
        return new self('The home page cannot be assigned a parent page.');
    }

    public static function hasChildren(int $pageId): self
    {
        return new self("CMS page [{$pageId}] cannot be deleted while it still has child pages.");
    }

    public static function invalidSiblingOrder(string $reason): self
    {
        return new self("Invalid CMS page sibling ordering: {$reason}");
    }
}
