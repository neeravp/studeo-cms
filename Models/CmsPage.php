<?php

declare(strict_types=1);

namespace Studeo\Cms\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Studeo\Cms\Enums\CmsPageStatus;
use Studeo\Cms\Enums\CmsVisibility;
use Studeo\Cms\Support\Tables;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $slug
 * @property string $path
 * @property bool $is_home
 * @property string $title
 * @property string|null $subtitle
 * @property string|null $template
 * @property string|null $blueprint_key
 * @property CmsPageStatus $status
 * @property CmsVisibility $visibility
 * @property string|null $access_policy_key
 * @property string|null $unauthorized_redirect
 * @property int $position
 * @property bool $is_in_sitemap
 * @property Carbon|null $published_at
 * @property Carbon|null $unpublished_at
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $seo_robots
 * @property string|null $og_image_url
 * @property string|null $og_image_alt
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read CmsPage|null $parent
 * @property-read Collection<int, CmsPage> $children
 */
final class CmsPage extends Model
{
    protected $fillable = [
        'parent_id',
        'slug',
        'path',
        'is_home',
        'title',
        'subtitle',
        'template',
        'blueprint_key',
        'status',
        'visibility',
        'access_policy_key',
        'unauthorized_redirect',
        'position',
        'is_in_sitemap',
        'published_at',
        'unpublished_at',
        'seo_title',
        'seo_description',
        'seo_robots',
        'og_image_url',
        'og_image_alt',
    ];

    public function getTable(): string
    {
        return Tables::name('pages');
    }

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'is_home' => 'boolean',
            'status' => CmsPageStatus::class,
            'visibility' => CmsVisibility::class,
            'position' => 'integer',
            'is_in_sitemap' => 'boolean',
            'published_at' => 'datetime',
            'unpublished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CmsPage, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<CmsPage, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    /**
     * @param  Builder<CmsPage>  $query
     * @return Builder<CmsPage>
     */
    public function scopeLive(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $moment = $at ?? now();

        return $query->where('status', CmsPageStatus::Published->value)
            ->where(static function (Builder $nested) use ($moment): void {
                $nested->whereNull('published_at')->orWhere('published_at', '<=', $moment);
            })
            ->where(static function (Builder $nested) use ($moment): void {
                $nested->whereNull('unpublished_at')->orWhere('unpublished_at', '>', $moment);
            });
    }

    public function isLiveAt(?CarbonInterface $at = null): bool
    {
        $moment = $at ?? now();

        return $this->status === CmsPageStatus::Published
            && $this->hasReachedPublishWindow($moment)
            && $this->isBeforeUnpublishWindow($moment);
    }

    private function hasReachedPublishWindow(CarbonInterface $moment): bool
    {
        return $this->published_at === null || $this->published_at->lessThanOrEqualTo($moment);
    }

    private function isBeforeUnpublishWindow(CarbonInterface $moment): bool
    {
        return $this->unpublished_at === null || $this->unpublished_at->greaterThan($moment);
    }
}
