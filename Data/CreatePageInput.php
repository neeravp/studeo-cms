<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Carbon\Carbon;
use DateTimeInterface;
use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Enums\CmsVisibility;
use Studeo\Cms\Support\InputData;

final readonly class CreatePageInput extends InputData
{
    protected function __construct(
        public string $title,
        public string $slug,
        public ?int $parent_id = null,
        public bool $is_home = false,
        public ?string $subtitle = null,
        public ?string $template = null,
        public ?string $blueprint_key = null,
        public CmsPageStatus $status = CmsPageStatus::Draft,
        public CmsVisibility $visibility = CmsVisibility::Public,
        public ?string $access_policy_key = null,
        public ?string $unauthorized_redirect = null,
        public ?int $position = null,
        public bool $is_in_sitemap = true,
        public ?Carbon $published_at = null,
        public ?Carbon $unpublished_at = null,
        public ?string $seo_title = null,
        public ?string $seo_description = null,
        public ?string $seo_robots = null,
        public ?string $og_image_url = null,
        public ?string $og_image_alt = null,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromValidated(array $payload): self
    {
        return new self(
            title: trim((string) ($payload['title'] ?? '')),
            slug: strtolower(trim((string) ($payload['slug'] ?? ''))),
            parent_id: self::nullableInt($payload['parent_id'] ?? null),
            is_home: (bool) ($payload['is_home'] ?? false),
            subtitle: self::nullableTrimmed($payload['subtitle'] ?? null),
            template: self::nullableTrimmed($payload['template'] ?? null),
            blueprint_key: self::nullableTrimmed($payload['blueprint_key'] ?? null),
            status: self::resolveStatus($payload['status'] ?? CmsPageStatus::Draft),
            visibility: self::resolveVisibility($payload['visibility'] ?? CmsVisibility::Public),
            access_policy_key: self::nullableTrimmed($payload['access_policy_key'] ?? null),
            unauthorized_redirect: self::nullableTrimmed($payload['unauthorized_redirect'] ?? null),
            position: self::nullableInt($payload['position'] ?? null),
            is_in_sitemap: (bool) ($payload['is_in_sitemap'] ?? true),
            published_at: self::parseCarbon($payload['published_at'] ?? null),
            unpublished_at: self::parseCarbon($payload['unpublished_at'] ?? null),
            seo_title: self::nullableTrimmed($payload['seo_title'] ?? null),
            seo_description: self::nullableTrimmed($payload['seo_description'] ?? null),
            seo_robots: self::nullableTrimmed($payload['seo_robots'] ?? null),
            og_image_url: self::nullableTrimmed($payload['og_image_url'] ?? null),
            og_image_alt: self::nullableTrimmed($payload['og_image_alt'] ?? null),
        );
    }

    private static function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private static function nullableTrimmed(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function resolveStatus(mixed $value): CmsPageStatus
    {
        if ($value instanceof CmsPageStatus) {
            return $value;
        }

        return is_string($value) ? CmsPageStatus::from($value) : CmsPageStatus::Draft;
    }

    private static function resolveVisibility(mixed $value): CmsVisibility
    {
        if ($value instanceof CmsVisibility) {
            return $value;
        }

        return is_string($value) ? CmsVisibility::from($value) : CmsVisibility::Public;
    }

    private static function parseCarbon(mixed $value): ?Carbon
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        return self::isNonBlankString($value) ? Carbon::parse($value) : null;
    }

    /**
     * @phpstan-assert-if-true non-empty-string $value
     */
    private static function isNonBlankString(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
