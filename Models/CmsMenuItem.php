<?php

declare(strict_types=1);

namespace Studeo\Cms\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Studeo\Cms\Enums\MenuTarget;
use Studeo\Cms\Support\Tables;

/**
 * @property int $id
 * @property int $menu_id
 * @property int|null $parent_id
 * @property int $position
 * @property string $label
 * @property int|null $page_id
 * @property string|null $url
 * @property MenuTarget $target
 * @property string|null $icon
 * @property bool $is_visible
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read CmsMenu $menu
 * @property-read CmsMenuItem|null $parent
 * @property-read Collection<int, CmsMenuItem> $children
 * @property-read CmsPage|null $page
 */
final class CmsMenuItem extends Model
{
    protected $fillable = [
        'menu_id',
        'parent_id',
        'position',
        'label',
        'page_id',
        'url',
        'target',
        'icon',
        'is_visible',
    ];

    public function getTable(): string
    {
        return Tables::name('menu_items');
    }

    protected function casts(): array
    {
        return [
            'menu_id' => 'integer',
            'parent_id' => 'integer',
            'position' => 'integer',
            'page_id' => 'integer',
            'target' => MenuTarget::class,
            'is_visible' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CmsMenu, $this>
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(CmsMenu::class, 'menu_id');
    }

    /**
     * @return BelongsTo<CmsMenuItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<CmsMenuItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    /**
     * @return BelongsTo<CmsPage, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(CmsPage::class, 'page_id');
    }
}
