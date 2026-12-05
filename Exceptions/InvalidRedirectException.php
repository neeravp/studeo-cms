<?php

declare(strict_types=1);

namespace Studeo\Cms\Exceptions;

final class InvalidRedirectException extends CmsException
{
    public static function selfRedirect(string $sourcePath): self
    {
        return new self("CMS redirect source [{$sourcePath}] cannot point to itself.");
    }

    public static function unsafeTarget(string $targetUrl): self
    {
        return new self("CMS redirect target [{$targetUrl}] is not a safe URL or path.");
    }

    public static function unsupportedStatusCode(int $statusCode): self
    {
        return new self("CMS redirect status code [{$statusCode}] must be 301 or 302.");
    }
}
