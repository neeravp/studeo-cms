<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studeo\Cms\Data\UpdateMenuInput;
use Studeo\Cms\Rules\CmsKeyRule;

final class UpdateMenuRequest extends FormRequest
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
            'key' => ['sometimes', 'required', 'string', new CmsKeyRule],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'max_root_items' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'max_depth' => ['sometimes', 'integer', 'min:1', 'max:6'],
            'is_enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): UpdateMenuInput
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return UpdateMenuInput::fromValidated($validated);
    }
}
