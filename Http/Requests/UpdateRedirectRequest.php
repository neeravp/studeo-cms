<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Studeo\Cms\Data\UpdateRedirectInput;
use Studeo\Cms\Rules\CmsPathRule;
use Studeo\Cms\Rules\SafeRedirectTargetRule;

final class UpdateRedirectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source_path' => ['sometimes', 'required', 'string', new CmsPathRule],
            'target_url' => ['sometimes', 'required', 'string', 'max:2048', new SafeRedirectTargetRule],
            'status_code' => ['sometimes', 'integer', Rule::in([301, 302])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): UpdateRedirectInput
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return UpdateRedirectInput::fromValidated($validated);
    }
}
