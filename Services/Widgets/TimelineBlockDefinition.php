<?php

declare(strict_types=1);

namespace Studeo\Cms\Services\Widgets;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use InvalidArgumentException;
use Studeo\Cms\Enums\TimelineEmphasis;
use Studeo\Cms\Models\TimelineBlock;
use Studeo\Cms\Models\TimelineRow;
use Studeo\Content\Contracts\BlockTypeDefinition;

final class TimelineBlockDefinition implements BlockTypeDefinition
{
    public function __construct(
        private readonly TimelinePayloadMapper $mapper = new TimelinePayloadMapper,
    ) {}

    public function type(): string
    {
        return 'timeline';
    }

    public function modelClass(): string
    {
        return TimelineBlock::class;
    }

    public function defaultPayload(): array
    {
        return $this->mapper->defaultPayload();
    }

    public function validatePayload(array $payload): array
    {
        return $this->mapper->validateAndNormalize($payload);
    }

    public function persist(int $blockId, array $payload): Model
    {
        $merged = array_merge($this->defaultPayload(), $payload);
        $columns = $this->mapper->normalizeColumns($merged['columns']);

        /** @var TimelineBlock $block */
        $block = TimelineBlock::query()->updateOrCreate(
            ['block_id' => $blockId],
            [
                'title' => $merged['title'],
                'subtitle' => $merged['subtitle'],
                'first_column_label' => $merged['first_column_label'] ?? 'Workstream',
                'columns' => $columns,
            ],
        );

        $this->replaceRows($block, $merged['rows']);

        return $block->load('rows');
    }

    public function hydrateBatch(array $blockIds): array
    {
        if ($blockIds === []) {
            return [];
        }

        /** @var array<int, TimelineBlock> $models */
        $models = TimelineBlock::query()
            ->whereIn('block_id', $blockIds)
            ->with([
                'rows' => static function (Relation $query): void {
                    $query->orderBy('position')->orderBy('id');
                },
            ])
            ->get()
            ->keyBy('block_id')
            ->all();

        return $models;
    }

    public function serialize(Model $typedBlock): array
    {
        $block = $this->requireTimelineBlock($typedBlock);

        return [
            'title' => $block->title,
            'subtitle' => $block->subtitle,
            'first_column_label' => $block->first_column_label,
            'columns' => array_values($block->columns),
            'rows' => $this->mapper->serializeRows($this->resolveOrderedRows($block)),
        ];
    }

    public function cloneToBlock(Model $sourceTypedBlock, int $targetBlockId): Model
    {
        $source = $this->requireTimelineBlock($sourceTypedBlock);

        return $this->persist($targetBlockId, $this->serialize($source));
    }

    private function replaceRows(TimelineBlock $block, mixed $rows): void
    {
        $block->rows()->delete();

        if (! is_array($rows)) {
            return;
        }

        foreach (array_values($rows) as $index => $row) {
            $this->insertRow($block->id, (int) $index, $row);
        }
    }

    private function insertRow(int $timelineBlockId, int $index, mixed $row): void
    {
        if (! is_array($row)) {
            return;
        }

        TimelineRow::query()->create([
            'timeline_block_id' => $timelineBlockId,
            'position' => is_numeric($row['position'] ?? null) ? (int) $row['position'] : $index,
            'label' => trim((string) ($row['label'] ?? '')),
            'start_pct' => round((float) ($row['start_pct'] ?? 0), 2),
            'length_pct' => round((float) ($row['length_pct'] ?? 0), 2),
            'emphasis' => (string) ($row['emphasis'] ?? TimelineEmphasis::Normal->value),
        ]);
    }

    private function requireTimelineBlock(Model $typedBlock): TimelineBlock
    {
        if (! $typedBlock instanceof TimelineBlock) {
            throw new InvalidArgumentException('Expected instance of '.TimelineBlock::class.'.');
        }

        return $typedBlock;
    }

    /**
     * @return Collection<int, TimelineRow>
     */
    private function resolveOrderedRows(TimelineBlock $block): Collection
    {
        if ($block->relationLoaded('rows')) {
            return $block->rows;
        }

        return $block->rows()->get();
    }
}
