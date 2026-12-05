<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Enums\TimelineEmphasis;
use Studeo\Cms\Models\TimelineRow;
use Studeo\Cms\Support\DtoValues;
use Studeo\Cms\Support\OutputData;

final readonly class TimelineRowData extends OutputData
{
    public function __construct(
        public int $position,
        public string $label,
        public float $startPct,
        public float $lengthPct,
        public TimelineEmphasis $emphasis = TimelineEmphasis::Normal,
    ) {}

    public static function fromModel(TimelineRow $row): self
    {
        return new self(
            position: $row->position,
            label: $row->label,
            startPct: (float) $row->start_pct,
            lengthPct: (float) $row->length_pct,
            emphasis: $row->emphasis,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            position: DtoValues::int($data, 'position'),
            label: DtoValues::string($data, 'label'),
            startPct: DtoValues::float($data, 'start_pct'),
            lengthPct: DtoValues::float($data, 'length_pct'),
            emphasis: DtoValues::enum($data, 'emphasis', TimelineEmphasis::class, TimelineEmphasis::Normal),
        );
    }
}
