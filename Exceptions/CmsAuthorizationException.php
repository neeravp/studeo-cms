<?php

declare(strict_types=1);

namespace Studeo\Cms\Exceptions;

final class CmsAuthorizationException extends CmsException
{
    public static function denied(string $message = 'You are not authorized to perform this CMS action.'): self
    {
        return new self($message);
    }
}
