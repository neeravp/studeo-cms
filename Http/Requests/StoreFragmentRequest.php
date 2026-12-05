<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studeo\Cms\Data\CreateFragmentInput;
use Studeo\Cms\Rules\CmsKeyRule;

final class StoreFragmentRequest extends FormRequest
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
            'blueprint_key' => ['sometimes', 'nullable', 'string', new CmsKeyRule],
            'is_enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): CreateFragmentInput
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return CreateFragmentInput::fromValidated($validated);
    }
}
