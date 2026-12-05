<?php

declare(strict_types=1);

namespace Studeo\Cms\Exceptions;

final class StructureFrozenException extends CmsException
{
    public static function cannotCreatePage(): self
    {
        return new self('CMS structure is frozen (cms.structure.frozen); creating pages is disabled.');
    }

    public static function cannotDeletePage(): self
    {
        return new self('CMS structure is frozen (cms.structure.frozen); deleting pages is disabled.');
    }

    public static function cannotModifyPageStructure(): self
    {
        return new self('CMS structure is frozen (cms.structure.frozen); changing page slug, parent, home status, template, or blueprint is disabled.');
    }

    public static function cannotCreateFragment(): self
    {
        return new self('CMS structure is frozen (cms.structure.frozen); creating fragments is disabled.');
    }

    public static function cannotDeleteFragment(): self
    {
        return new self('CMS structure is frozen (cms.structure.frozen); deleting fragments is disabled.');
    }

    public static function cannotModifyFragmentStructure(): self
    {
        return new self('CMS structure is frozen (cms.structure.frozen); changing fragment key or blueprint is disabled.');
    }

    public static function cannotCreateMenu(): self
    {
        return new self('CMS structure is frozen (cms.structure.frozen); creating menus is disabled.');
    }

    public static function cannotDeleteMenu(): self
    {
        return new self('CMS structure is frozen (cms.structure.frozen); deleting menus is disabled.');
    }

    public static function cannotModifyMenuStructure(): self
    {
        return new self('CMS structure is frozen (cms.structure.frozen); changing menu key, max root items, or max depth is disabled.');
    }
}
