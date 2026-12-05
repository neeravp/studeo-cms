<?php

declare(strict_types=1);

namespace Studeo\Cms\Services\Widgets;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Studeo\Cms\Enums\TimelineEmphasis;
use Studeo\Cms\Models\TimelineRow;

final class TimelinePayloadMapper
{
    /**
     * @return array{title: null, subtitle: null, first_column_label: string, columns: list<string>, rows: list<never>}
     */
    public function defaultPayload(): array
    {
        return [
            'title' => null,
            'subtitle' => null,
            'first_column_label' => 'Workstream',
            'columns' => ['Phase 1', 'Phase 2', 'Phase 3', 'Phase 4'],
            'rows' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function validateAndNormalize(array $payload): array
    {
        /** @var array<string, mixed> $validated */
        $validated = Validator::make($payload, [
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string'],
            'first_column_label' => ['sometimes', 'string', 'min:1', 'max:120'],
            'columns' => ['sometimes', 'array', 'min:1', 'max:12'],
            'columns.*' => ['required', 'string', 'min:1', 'max:60'],
            'rows' => ['sometimes', 'array', 'max:50'],
            'rows.*.label' => ['required', 'string', 'min:1', 'max:255'],
            'rows.*.start_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'rows.*.length_pct' => ['required', 'numeric', 'gt:0', 'max:100'],
            'rows.*.emphasis' => ['sometimes', 'string', 'in:normal,critical'],
        ])->validate();

        $merged = array_merge($this->defaultPayload(), $validated);
        $merged['columns'] = $this->normalizeColumns($merged['columns']);
        $merged['rows'] = $this->normalizeRows($merged['rows']);

        return $merged;
    }

    /**
     * @return list<string>
     */
    public function normalizeColumns(mixed $columns): array
    {
        if (! is_array($columns)) {
            return ['Phase 1', 'Phase 2', 'Phase 3', 'Phase 4'];
        }

        return array_values(array_map(static fn (mixed $col): string => trim((string) $col), $columns));
    }

    /**
     * @param  Collection<int, TimelineRow>  $rows
     * @return list<array{position: int, label: string, start_pct: float, length_pct: float, emphasis: string}>
     */
    public function serializeRows(Collection $rows): array
    {
        return array_values($rows->map(static fn (TimelineRow $row): array => [
            'position' => $row->position,
            'label' => $row->label,
            'start_pct' => (float) $row->start_pct,
            'length_pct' => (float) $row->length_pct,
            'emphasis' => $row->emphasis->value,
        ])->all());
    }

    /**
     * @return list<array{position: int, label: string, start_pct: float, length_pct: float, emphasis: string}>
     */
    private function normalizeRows(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $normalized = [];

        foreach (array_values($rows) as $index => $row) {
            $normalized[] = $this->normalizeRow((int) $index, $row);
        }

        return $normalized;
    }

    /**
     * @return array{position: int, label: string, start_pct: float, length_pct: float, emphasis: string}
     */
    private function normalizeRow(int $index, mixed $row): array
    {
        $rowData = is_array($row) ? $row : [];
        $start = round((float) ($rowData['start_pct'] ?? 0), 2);
        $length = round((float) ($rowData['length_pct'] ?? 0), 2);

        if ($start + $length > 100.0) {
            throw ValidationException::withMessages([
                "rows.{$index}.length_pct" => ['Timeline bar start_pct plus length_pct must not exceed 100.'],
            ]);
        }

        $emphasis = (string) ($rowData['emphasis'] ?? TimelineEmphasis::Normal->value);

        return [
            'position' => $index,
            'label' => trim((string) ($rowData['label'] ?? '')),
            'start_pct' => $start,
            'length_pct' => $length,
            'emphasis' => TimelineEmphasis::from($emphasis)->value,
        ];
    }
}
