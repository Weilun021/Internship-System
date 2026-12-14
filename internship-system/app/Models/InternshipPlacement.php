<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InternshipPlacement extends Model
{
    public function scopeAwaitingEvaluation(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('lifecycle_status', 'active')->withApprovedReports()
            ->whereHas('session', fn ($cohort) => $cohort->whereNotIn('status', ['archived', 'deleted']))
            ->whereDoesntHave('evaluations', fn ($evaluation) => $evaluation->where('reviewer_type', 'academic')->where('status', 'submitted'));
    }

    public function scopeWithApprovedReports(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->whereHas('submissions', fn ($reports) => $reports->where('kind', 'report')
            ->whereIn('report_category', ['final', 'combined'])->where('status', 'approved'))
            ->whereDoesntHave('requirements', fn ($requirements) => $requirements->where('kind', 'report')
                ->whereDoesntHave('submission', fn ($submission) => $submission->where('status', 'approved')));
    }

    protected $fillable = [
        'training_session_id', 'confirmed_by', 'confirmed_at',
        'internship_application_id',
        'student_id',
        'company_id',
        'supervisor_id',
        'training_period',
        'starts_on',
        'ends_on',
        'lifecycle_status',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(InternshipApplication::class, 'internship_application_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id')->withTrashed();
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(SubmissionRequirement::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ProgressSubmission::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(InternshipEvaluation::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(SupervisionMeeting::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(PlacementMessage::class);
    }

    public function result(): HasOne
    {
        return $this->hasOne(AssessmentResult::class);
    }
}
