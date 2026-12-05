<?php

declare(strict_types=1);

namespace Studeo\Cms\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Studeo\Cms\Support\Tables;

/**
 * @property int $id
 * @property int $block_id
 * @property string|null $title
 * @property string|null $subtitle
 * @property string $first_column_label
 * @property list<string> $columns
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, TimelineRow> $rows
 */
final class TimelineBlock extends Model
{
    protected $fillable = [
        'block_id',
        'title',
        'subtitle',
        'first_column_label',
        'columns',
    ];

    public function getTable(): string
    {
        return Tables::name('timeline_blocks');
    }

    protected function casts(): array
    {
        return [
            'block_id' => 'integer',
            'columns' => 'array',
        ];
    }

    /**
     * @return HasMany<TimelineRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(TimelineRow::class, 'timeline_block_id')->orderBy('position')->orderBy('id');
    }
}
