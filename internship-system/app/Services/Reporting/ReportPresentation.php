<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use Illuminate\Support\Collection;

final class ReportPresentation
{
    public static function metric(string $label, int|float|string|null $value, string $hint = '', string $tone = 'neutral'): array
    {
        return compact('label', 'value', 'hint', 'tone');
    }

    public static function percent(int|float $numerator, int|float $denominator): ?float
    {
        return $denominator > 0 ? round($numerator / $denominator * 100, 1) : null;
    }

    public static function rate(int|float $numerator, int|float $denominator): string
    {
        $rate = self::percent($numerator, $denominator);

        return $rate === null ? 'Not available' : number_format($rate, 1).'%';
    }

    public static function chart(string $title, array $values, string $note = '', string $unit = 'records'): array
    {
        $items = [];
        foreach ($values as $label => $value) {
            $items[] = ['label' => (string) $label, 'value' => $value];
        }

        return compact('title', 'items', 'note', 'unit');
    }

    public static function table(string $title, array|Collection $rows, string $note = ''): array
    {
        \App\Support\WorkflowRules::check(count($rows) <= ReportBudget::MAX_RECORDS,
            'Choose a cohort or narrow the filters to show at most 5,000 report rows.');
        return ['title' => $title, 'rows' => $rows instanceof Collection ? $rows->values()->all() : array_values($rows), 'note' => $note];
    }

    public static function result(string $purpose, array $metrics, array $charts, array $tables, array $notes = []): array
    {
        return compact('purpose', 'metrics', 'charts', 'tables', 'notes');
    }
}
