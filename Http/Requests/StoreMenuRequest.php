<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studeo\Cms\Data\CreateMenuInput;
use Studeo\Cms\Rules\CmsKeyRule;

final class StoreMenuRequest extends FormRequest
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
            'key' => ['required', 'string', new CmsKeyRule],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'max_root_items' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'max_depth' => ['sometimes', 'integer', 'min:1', 'max:6'],
            'is_enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): CreateMenuInput
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return CreateMenuInput::fromValidated($validated);
    }
}
