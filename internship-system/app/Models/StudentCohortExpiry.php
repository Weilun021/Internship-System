<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentCohortExpiry extends Model
{
    public $timestamps = false;

    protected $fillable = ['student_id', 'training_session_id', 'expired_at'];

    protected function casts(): array
    {
        return ['expired_at' => 'datetime'];
    }

    public static function excludeFrom(Builder $query): void
    {
        $model = $query->getModel();
        $query->whereNotExists(fn ($expired) => $expired->selectRaw('1')->from('student_cohort_expiries')
            ->whereColumn('student_cohort_expiries.student_id', $model->qualifyColumn('student_id'))
            ->whereColumn('student_cohort_expiries.training_session_id', $model->qualifyColumn('training_session_id')));
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }
}
