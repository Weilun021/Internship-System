<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class WeeklyLogbook extends ProgressSubmission
{
    protected static function booted(): void
    {
        static::addGlobalScope('logbook', fn (Builder $query) => $query->where('kind', 'logbook'));
        static::creating(function (WeeklyLogbook $logbook): void {
            $logbook->kind = 'logbook';
        });
    }
}
