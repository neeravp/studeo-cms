<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studeo\Cms\Data\ReorderMenuItemsInput;

final class ReorderMenuItemsRequest extends FormRequest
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
            'parent_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'item_ids' => ['present', 'array'],
            'item_ids.*' => ['integer', 'min:1'],
        ];
    }

    public function toInput(int $menuId): ReorderMenuItemsInput
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();
        $validated['menu_id'] = $menuId;

        return ReorderMenuItemsInput::fromValidated($validated);
    }
}
