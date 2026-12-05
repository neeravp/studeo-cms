<?php

declare(strict_types=1);

namespace Studeo\Cms\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Studeo\Cms\Support\Tables;

/**
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string|null $description
 * @property string|null $blueprint_key
 * @property bool $is_enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class CmsFragment extends Model
{
    protected $fillable = [
        'key',
        'name',
        'description',
        'blueprint_key',
        'is_enabled',
    ];

    public function getTable(): string
    {
        return Tables::name('fragments');
    }

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }

    /**
     * @param  Builder<CmsFragment>  $query
     * @return Builder<CmsFragment>
     */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }
}
