<?php

declare(strict_types=1);

namespace Studeo\Cms\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Studeo\Cms\Enums\TimelineEmphasis;
use Studeo\Cms\Support\Tables;

/**
 * @property int $id
 * @property int $timeline_block_id
 * @property int $position
 * @property string $label
 * @property float|string $start_pct
 * @property float|string $length_pct
 * @property TimelineEmphasis $emphasis
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TimelineBlock $timelineBlock
 */
final class TimelineRow extends Model
{
    protected $fillable = [
        'timeline_block_id',
        'position',
        'label',
        'start_pct',
        'length_pct',
        'emphasis',
    ];

    public function getTable(): string
    {
        return Tables::name('timeline_rows');
    }

    protected function casts(): array
    {
        return [
            'timeline_block_id' => 'integer',
            'position' => 'integer',
            'start_pct' => 'float',
            'length_pct' => 'float',
            'emphasis' => TimelineEmphasis::class,
        ];
    }

    /**
     * @return BelongsTo<TimelineBlock, $this>
     */
    public function timelineBlock(): BelongsTo
    {
        return $this->belongsTo(TimelineBlock::class, 'timeline_block_id');
    }
}
