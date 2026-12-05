<?php

declare(strict_types=1);

namespace Studeo\Cms\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Studeo\Cms\Support\Paths;

final class CmsKeyRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Paths::isValidKey($value)) {
            $fail("The {$attribute} must be a lowercase ASCII key using letters, numbers, hyphens, underscores, or dots.");
        }
    }
}
