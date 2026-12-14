<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Support\WorkflowRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

final class ReportBudget
{
    public const MAX_RECORDS = 5000;
    public const BATCH_SIZE = 100;
    public const MAX_BYTES = 16777216;

    private int $bytes = 0;
    private int $models = 0;
    private \WeakMap $seen;

    public function __construct()
    {
        $this->seen = new \WeakMap;
    }

    public function load(Builder $query): Collection
    {
        WorkflowRules::check((clone $query)->toBase()->getCountForPagination() <= self::MAX_RECORDS,
            'Choose a cohort or narrow the filters to show at most 5,000 records.');
        $records = new Collection;
        (clone $query)->orderBy($query->getModel()->getQualifiedKeyName())->chunk(self::BATCH_SIZE, function ($batch) use ($records): void {
            WorkflowRules::check($records->count() + $batch->count() <= self::MAX_RECORDS,
                'This report changed while loading. Narrow the filters and try again.');
            $this->acceptModels($batch);
            foreach ($batch as $record) $records->push($record);
        });
        return $records;
    }

    public function acceptModels(iterable $records): void
    {
        foreach ($records as $record) {
            if (! $record instanceof Model || isset($this->seen[$record])) continue;
            $this->seen[$record] = true;
            $this->models++;
            $this->bytes += 1024;
            WorkflowRules::check($this->models <= 50000, 'This report is too large. Choose a cohort or narrow the filters.');
            $this->acceptValues($record->getAttributes());
            foreach ($record->getRelations() as $relation) {
                if ($relation instanceof Model) $this->acceptModels([$relation]);
                elseif (is_iterable($relation)) $this->acceptModels($relation);
            }
        }
    }

    public function acceptValues(iterable $values): void
    {
        foreach ($values as $value) {
            if (is_array($value)) $this->acceptValues($value);
            else $this->bytes += is_string($value) ? strlen($value) : 16;
            WorkflowRules::check($this->bytes <= self::MAX_BYTES,
                'This report is too large. Choose a cohort or narrow the filters.');
        }
    }
}
