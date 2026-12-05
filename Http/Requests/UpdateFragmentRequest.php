<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studeo\Cms\Data\UpdateFragmentInput;
use Studeo\Cms\Rules\CmsKeyRule;

final class UpdateFragmentRequest extends FormRequest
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
            'blueprint_key' => ['sometimes', 'nullable', 'string', new CmsKeyRule],
            'is_enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): UpdateFragmentInput
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return UpdateFragmentInput::fromValidated($validated);
    }
}
