<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InternshipApplication extends Model
{
    public function scopeWithoutMissedCohorts(Builder $query): void
    {
        StudentCohortExpiry::excludeFrom($query);
    }

    public function hasMissedCohort(): bool
    {
        return StudentCohortExpiry::where('student_id', $this->student_id)
            ->where('training_session_id', $this->training_session_id)->exists();
    }

    protected $fillable = [
        'training_session_id', 'supervisor_id', 'student_resume_id', 'proposed_start', 'proposed_end', 'agreement_path',
        'academic_decision', 'academic_comment', 'academic_reviewed_by', 'academic_reviewed_at', 'offered_at',
        'request_submitted_at', 'offer_due_at', 'offer_summary',
        'offer_source', 'placement_details', 'acceptance_form_path', 'parent_acknowledgement_path', 'indemnity_path', 'hired_evidence_path',
        'student_id',
        'internship_opportunity_id',
        'message', 'application_answer', 'candidate_snapshot', 'hr_reviewed_at', 'withdrawn_at',
        'company_response',
        'student_decision',
        'admin_decision',
        'offer_letter_path',
        'review_comment',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $hidden = ['offer_summary', 'candidate_snapshot', 'application_answer', 'offer_letter_path', 'agreement_path', 'placement_details',
        'acceptance_form_path', 'parent_acknowledgement_path', 'indemnity_path', 'hired_evidence_path'];

    protected function casts(): array
    {
        return [
            'offer_summary' => 'array', 'offer_due_at' => 'datetime',
            'request_submitted_at' => 'datetime',
            'placement_details' => 'array',
            'candidate_snapshot' => 'array',
            'proposed_start' => 'date', 'proposed_end' => 'date', 'academic_reviewed_at' => 'datetime', 'offered_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function documentName(string $kind, ?string $path, string $fallback): string
    {
        if (! $path) {
            return $fallback;
        }

        return $this->documents()->where('kind', $kind)->where('document_path', $path)
            ->latest('id')->value('original_name') ?: $fallback;
    }

    public function recruitmentStatus(): string
    {
        if ($this->withdrawn_at) {
            return 'Withdrawn';
        }
        if ($this->offer_source === 'external') {
            return $this->student_decision === 'accepted' ? 'Accepted' : 'External offer';
        }
        if ($this->company_response === 'accepted') {
            return match ($this->student_decision) {
                'accepted' => 'Accepted', 'declined' => 'Offer declined', default => $this->offerExpired() ? 'Offer expired' : 'Offer Sent',
            };
        }
        if ($this->company_response === 'rejected') {
            return 'Rejected';
        }
        $meeting = $this->latestInterview;

        return match (true) {
            $this->company_response === 'shortlisted' => 'Shortlisted',
            $meeting?->status === 'completed' => 'Interview Completed',
            $meeting?->status === 'scheduled' => 'Interview Scheduled',
            (bool) $this->hr_reviewed_at => 'Under Review',
            default => 'Applied',
        };
    }

    public function offerExpired(): bool
    {
        return $this->company_response === 'accepted' && $this->student_decision === 'pending'
            && $this->offer_due_at !== null && $this->offer_due_at->lte(now());
    }

    public function latestInterview(): HasOne
    {
        return $this->hasOne(SupervisionMeeting::class)->latestOfMany();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(InternshipOpportunity::class, 'internship_opportunity_id');
    }

    public function placement(): HasOne
    {
        return $this->hasOne(InternshipPlacement::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id')->withTrashed();
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(StudentResume::class, 'student_resume_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(SupervisionMeeting::class);
    }
}
