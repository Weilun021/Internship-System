<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\RecruitmentDates;

class TrainingSession extends Model
{
    protected $fillable = [
        'name',
        'remark',
        'starts_on',
        'ends_on',
        'application_deadline',
        'status',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'application_deadline' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function scopeAcceptingApplications(Builder $query): Builder
    {
        return $query->where('status', 'open')->whereDate('starts_on', '>', RecruitmentDates::today());
    }

    public function acceptsApplications(): bool
    {
        return $this->status === 'open' && $this->starts_on !== null
            && $this->starts_on->toDateString() > RecruitmentDates::today();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(SupervisorAssignment::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class);
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(InternshipOpportunity::class);
    }

    public function schemes(): HasMany
    {
        return $this->hasMany(AssessmentScheme::class);
    }

    public function submissionTemplates(): HasMany
    {
        return $this->hasMany(SubmissionTemplate::class);
    }
}
