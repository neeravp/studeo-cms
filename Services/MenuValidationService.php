<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Illuminate\Support\Facades\Validator;
use Studeo\Cms\Data\CreateMenuInput;
use Studeo\Cms\Data\CreateMenuItemInput;
use Studeo\Cms\Data\UpdateMenuInput;
use Studeo\Cms\Data\UpdateMenuItemInput;
use Studeo\Cms\Exceptions\InvalidMenuException;
use Studeo\Cms\Rules\CmsKeyRule;
use Studeo\Cms\Support\SafeUrls;

final class MenuValidationService
{
    public function validateCreateMenu(CreateMenuInput $input): void
    {
        Validator::make($input->toArray(), [
            'key' => ['required', 'string', new CmsKeyRule],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'max_root_items' => ['nullable', 'integer', 'min:1'],
            'max_depth' => ['required', 'integer', 'min:1', 'max:6'],
        ])->validate();
    }

    public function validateUpdateMenu(UpdateMenuInput $input): void
    {
        Validator::make($this->presentFields($input->toArray(), $input->has(...)), [
            'key' => ['sometimes', 'required', 'string', new CmsKeyRule],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'max_root_items' => ['nullable', 'integer', 'min:1'],
            'max_depth' => ['sometimes', 'integer', 'min:1', 'max:6'],
        ])->validate();
    }

    public function validateCreateMenuItem(CreateMenuItemInput $input): void
    {
        $this->assertDestination($input->page_id, $input->url);

        Validator::make($input->toArray(), [
            'label' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:120'],
            'position' => ['nullable', 'integer', 'min:0'],
        ])->validate();
    }

    public function validateUpdateMenuItem(UpdateMenuItemInput $input, ?int $effectivePageId, ?string $effectiveUrl): void
    {
        $this->assertDestination($effectivePageId, $effectiveUrl);

        Validator::make($this->presentFields($input->toArray(), $input->has(...)), [
            'label' => ['sometimes', 'required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:120'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ])->validate();
    }

    private function assertDestination(?int $pageId, ?string $url): void
    {
        if ($this->isMissingDestination($pageId, $url)) {
            throw InvalidMenuException::missingDestination();
        }

        if ($this->isAmbiguousDestination($pageId, $url)) {
            throw InvalidMenuException::ambiguousDestination();
        }

        $this->assertSafeUrlIfPresent($url);
    }

    private function assertSafeUrlIfPresent(?string $url): void
    {
        if ($this->isUnsafeUrl($url)) {
            throw InvalidMenuException::unsafeUrl((string) $url);
        }
    }

    private function isMissingDestination(?int $pageId, ?string $url): bool
    {
        return $pageId === null && $url === null;
    }

    private function isAmbiguousDestination(?int $pageId, ?string $url): bool
    {
        return $pageId !== null && $url !== null;
    }

    private function isUnsafeUrl(?string $url): bool
    {
        return $url !== null && ! SafeUrls::isSafe($url);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  callable(string): bool  $has
     * @return array<string, mixed>
     */
    private function presentFields(array $raw, callable $has): array
    {
        return array_filter(
            $raw,
            static fn (string $key): bool => $has($key),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
