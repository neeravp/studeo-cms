<?php

declare(strict_types=1);

namespace Studeo\Cms\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Studeo\Cms\Support\Tables;

/**
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string|null $description
 * @property int|null $max_root_items
 * @property int $max_depth
 * @property bool $is_enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, CmsMenuItem> $items
 */
final class CmsMenu extends Model
{
    protected $fillable = [
        'key',
        'name',
        'description',
        'max_root_items',
        'max_depth',
        'is_enabled',
    ];

    public function getTable(): string
    {
        return Tables::name('menus');
    }

    protected function casts(): array
    {
        return [
            'max_root_items' => 'integer',
            'max_depth' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    /**
     * @return HasMany<CmsMenuItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CmsMenuItem::class, 'menu_id')->orderBy('position')->orderBy('id');
    }

    /**
     * @param  Builder<CmsMenu>  $query
     * @return Builder<CmsMenu>
     */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }
}
