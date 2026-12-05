<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Studeo\Cms\Data\UpdateMenuItemInput;
use Studeo\Cms\Enums\MenuTarget;

final class UpdateMenuItemRequest extends FormRequest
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
            'label' => ['sometimes', 'required', 'string', 'max:255'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'page_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'target' => ['sometimes', 'string', Rule::enum(MenuTarget::class)],
            'icon' => ['sometimes', 'nullable', 'string', 'max:120'],
            'is_visible' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toInput(): UpdateMenuItemInput
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return UpdateMenuItemInput::fromValidated($validated);
    }
}
