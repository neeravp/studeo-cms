<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Studeo\Cms\Data\CreateFragmentInput;
use Studeo\Cms\Data\CreatePageInput;
use Studeo\Cms\Data\CreateRedirectInput;
use Studeo\Cms\Data\UpdateFragmentInput;
use Studeo\Cms\Data\UpdatePageInput;
use Studeo\Cms\Data\UpdateRedirectInput;
use Studeo\Cms\Exceptions\InvalidRedirectException;
use Studeo\Cms\Rules\CmsKeyRule;
use Studeo\Cms\Rules\CmsPathRule;
use Studeo\Cms\Rules\CmsSlugRule;
use Studeo\Cms\Rules\SafeRedirectTargetRule;
use Studeo\Cms\Support\Paths;
use Studeo\Cms\Support\SafeUrls;

final class CmsValidationService
{
    public function validateCreatePage(CreatePageInput $input): void
    {
        Validator::make($input->toArray(), [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', new CmsSlugRule],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'template' => ['nullable', 'string', new CmsKeyRule],
            'blueprint_key' => ['nullable', 'string', new CmsKeyRule],
            'access_policy_key' => ['nullable', 'string', new CmsKeyRule],
            'unauthorized_redirect' => ['nullable', 'string', 'max:2048', new SafeRedirectTargetRule],
            'position' => ['nullable', 'integer', 'min:0'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_robots' => ['nullable', 'string', 'max:60'],
            'og_image_url' => ['nullable', 'string', 'max:2048', new SafeRedirectTargetRule],
            'og_image_alt' => ['nullable', 'string', 'max:255'],
        ])->validate();
    }

    public function validateUpdatePage(UpdatePageInput $input): void
    {
        Validator::make($this->presentPayload($input), [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', new CmsSlugRule],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'template' => ['nullable', 'string', new CmsKeyRule],
            'blueprint_key' => ['nullable', 'string', new CmsKeyRule],
            'access_policy_key' => ['nullable', 'string', new CmsKeyRule],
            'unauthorized_redirect' => ['nullable', 'string', 'max:2048', new SafeRedirectTargetRule],
            'position' => ['sometimes', 'integer', 'min:0'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_robots' => ['nullable', 'string', 'max:60'],
            'og_image_url' => ['nullable', 'string', 'max:2048', new SafeRedirectTargetRule],
            'og_image_alt' => ['nullable', 'string', 'max:255'],
        ])->validate();
    }

    public function validateCreateFragment(CreateFragmentInput $input): void
    {
        Validator::make($input->toArray(), [
            'key' => ['required', 'string', new CmsKeyRule],
            'name' => ['required', 'string', 'max:255'],
            'blueprint_key' => ['nullable', 'string', new CmsKeyRule],
        ])->validate();
    }

    public function validateUpdateFragment(UpdateFragmentInput $input): void
    {
        Validator::make($this->presentFragmentPayload($input), [
            'key' => ['sometimes', 'required', 'string', new CmsKeyRule],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'blueprint_key' => ['nullable', 'string', new CmsKeyRule],
        ])->validate();
    }

    public function validateCreateRedirect(CreateRedirectInput $input): void
    {
        $this->assertRedirectInvariants($input->source_path, $input->target_url, $input->status_code);

        Validator::make($input->toArray(), [
            'source_path' => ['required', 'string', new CmsPathRule],
            'target_url' => ['required', 'string', 'max:2048', new SafeRedirectTargetRule],
            'status_code' => ['required', 'integer', Rule::in([301, 302])],
        ])->validate();
    }

    public function validateUpdateRedirect(UpdateRedirectInput $input, string $effectiveSource, string $effectiveTarget, int $effectiveStatus): void
    {
        $this->assertRedirectInvariants($effectiveSource, $effectiveTarget, $effectiveStatus);

        Validator::make($this->presentRedirectPayload($input), [
            'source_path' => ['sometimes', 'required', 'string', new CmsPathRule],
            'target_url' => ['sometimes', 'required', 'string', 'max:2048', new SafeRedirectTargetRule],
            'status_code' => ['sometimes', 'integer', Rule::in([301, 302])],
        ])->validate();
    }

    private function assertRedirectInvariants(string $sourcePath, string $targetUrl, int $statusCode): void
    {
        if (! in_array($statusCode, [301, 302], true)) {
            throw InvalidRedirectException::unsupportedStatusCode($statusCode);
        }

        if (! SafeUrls::isSafe($targetUrl)) {
            throw InvalidRedirectException::unsafeTarget($targetUrl);
        }

        $this->assertNotSelfTargeting($sourcePath, $targetUrl);
    }

    private function assertNotSelfTargeting(string $sourcePath, string $targetUrl): void
    {
        $normalizedSource = Paths::normalize($sourcePath);

        if ($this->isSelfTargetingRedirect($normalizedSource, $targetUrl)) {
            throw InvalidRedirectException::selfRedirect($normalizedSource);
        }
    }

    private function isSelfTargetingRedirect(string $normalizedSource, string $targetUrl): bool
    {
        if (! str_starts_with($targetUrl, '/')) {
            return false;
        }

        $targetWithoutQuery = explode('?', $targetUrl, 2)[0];
        $targetWithoutFragment = explode('#', $targetWithoutQuery, 2)[0];

        return Paths::normalize($targetWithoutFragment) === $normalizedSource;
    }

    /**
     * @return array<string, mixed>
     */
    private function presentPayload(UpdatePageInput $input): array
    {
        $raw = $input->toArray();

        return array_filter(
            $raw,
            static fn (string $key): bool => $input->has($key),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function presentFragmentPayload(UpdateFragmentInput $input): array
    {
        $raw = $input->toArray();

        return array_filter(
            $raw,
            static fn (string $key): bool => $input->has($key),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function presentRedirectPayload(UpdateRedirectInput $input): array
    {
        $raw = $input->toArray();

        return array_filter(
            $raw,
            static fn (string $key): bool => $input->has($key),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
