<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class ProgressReport extends ProgressSubmission
{
    public const CATEGORIES = ['interim' => 'Progress report', 'final' => 'Final report', 'combined' => 'Progress and final reports'];

    public const FILE_LIMITS = ['interim' => 2, 'final' => 2];

    protected static function booted(): void
    {
        static::addGlobalScope('report', fn (Builder $query) => $query->where('kind', 'report'));
        static::creating(function (ProgressReport $report): void {
            $report->kind = 'report';
        });
    }
}
