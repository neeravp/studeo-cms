<?php

declare(strict_types=1);

namespace Studeo\Cms\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Studeo\Cms\Support\SafeUrls;

final class SafeRedirectTargetRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! SafeUrls::isSafe($value)) {
            $fail("The {$attribute} must be a safe relative path or HTTP(S) URL.");
        }
    }
}
