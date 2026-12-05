<?php

declare(strict_types=1);

namespace Studeo\Cms\Exceptions;

final class DuplicatePathException extends CmsException
{
    public static function forPagePath(string $path): self
    {
        $display = $path === '' ? '/' : "/{$path}";

        return new self("A CMS page already exists at path [{$display}].");
    }

    public static function forRedirectSource(string $sourcePath): self
    {
        $display = $sourcePath === '' ? '/' : "/{$sourcePath}";

        return new self("A CMS redirect already exists for source path [{$display}].");
    }

    public static function forHomePage(): self
    {
        return new self('A home CMS page already exists.');
    }
}
