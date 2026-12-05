<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Models\TimelineBlock;
use Studeo\Cms\Models\TimelineRow;
use Studeo\Cms\Support\DtoValues;
use Studeo\Cms\Support\OutputData;

final readonly class TimelineBlockData extends OutputData
{
    /**
     * @param  list<string>  $columns
     * @param  list<TimelineRowData>  $rows
     */
    public function __construct(
        public ?string $title,
        public ?string $subtitle,
        public string $firstColumnLabel,
        public array $columns,
        public array $rows = [],
    ) {}

    public static function fromModel(TimelineBlock $block): self
    {
        $rows = $block->rows->map(
            static fn (TimelineRow $row): TimelineRowData => TimelineRowData::fromModel($row),
        )->all();

        return new self(
            title: $block->title,
            subtitle: $block->subtitle,
            firstColumnLabel: $block->first_column_label,
            columns: array_values($block->columns),
            rows: array_values($rows),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            title: DtoValues::nullableString($data, 'title'),
            subtitle: DtoValues::nullableString($data, 'subtitle'),
            firstColumnLabel: DtoValues::string($data, 'first_column_label', 'Workstream'),
            columns: DtoValues::stringList($data, 'columns'),
            rows: DtoValues::mapList($data, 'rows', TimelineRowData::fromArray(...)),
        );
    }
}
