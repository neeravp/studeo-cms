<?php

declare(strict_types=1);

namespace Studeo\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Studeo\Cms\Data\UpdatePageInput;
use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Enums\CmsVisibility;
use Studeo\Cms\Rules\CmsKeyRule;
use Studeo\Cms\Rules\CmsSlugRule;
use Studeo\Cms\Rules\SafeRedirectTargetRule;

final class UpdatePageRequest extends FormRequest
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
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', new CmsSlugRule],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'is_home' => ['sometimes', 'boolean'],
            'subtitle' => ['sometimes', 'nullable', 'string', 'max:500'],
            'template' => ['sometimes', 'nullable', 'string', new CmsKeyRule],
            'blueprint_key' => ['sometimes', 'nullable', 'string', new CmsKeyRule],
            'status' => ['sometimes', 'string', Rule::enum(CmsPageStatus::class)],
            'visibility' => ['sometimes', 'string', Rule::enum(CmsVisibility::class)],
            'access_policy_key' => ['sometimes', 'nullable', 'string', new CmsKeyRule],
            'unauthorized_redirect' => ['sometimes', 'nullable', 'string', 'max:2048', new SafeRedirectTargetRule],
            'position' => ['sometimes', 'integer', 'min:0'],
            'is_in_sitemap' => ['sometimes', 'boolean'],
            'published_at' => ['sometimes', 'nullable', 'date'],
            'unpublished_at' => ['sometimes', 'nullable', 'date'],
            'seo_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo_description' => ['sometimes', 'nullable', 'string'],
            'seo_robots' => ['sometimes', 'nullable', 'string', 'max:60'],
            'og_image_url' => ['sometimes', 'nullable', 'string', 'max:2048', new SafeRedirectTargetRule],
            'og_image_alt' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function toInput(): UpdatePageInput
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return UpdatePageInput::fromValidated($validated);
    }
}
