<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studeo\Cms\Data\ReorderPagesInput;

final class ReorderPagesRequest extends FormRequest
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
            'page_ids' => ['present', 'array'],
            'page_ids.*' => ['integer', 'min:1'],
        ];
    }

    public function toInput(): ReorderPagesInput
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return ReorderPagesInput::fromValidated($validated);
    }
}
