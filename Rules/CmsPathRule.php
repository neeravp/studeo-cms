<?php

declare(strict_types=1);

namespace Studeo\Cms\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Studeo\Cms\Support\Paths;

final class CmsPathRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail("The {$attribute} must be a valid CMS path string.");

            return;
        }

        $trimmed = trim(trim($value), '/');
        $collapsed = preg_replace('/\/+/', '/', $trimmed) ?? $trimmed;

        if (! Paths::isSafePath($collapsed)) {
            $fail("The {$attribute} contains invalid path characters or dot segments.");
        }
    }
}
