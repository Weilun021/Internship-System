<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgressSubmission extends Model
{
    public function usesReportAttachments(): bool
    {
        return $this->report_category === 'combined' || (bool) $this->requirement?->report_item_key;
    }

    public function reportSections(): array
    {
        return $this->report_category === 'combined' ? ProgressReport::FILE_LIMITS
            : array_intersect_key(ProgressReport::FILE_LIMITS, [$this->report_category => true]);
    }

    public function isLate(): bool
    {
        if (! $this->submitted_at || ! $this->requirement) {
            return false;
        }
        $first = $this->relationLoaded('versions')
            ? $this->versions->sortBy('revision')->first()?->created_at
            : (array_key_exists('versions_min_created_at', $this->getAttributes())
                ? $this->getAttribute('versions_min_created_at') : $this->versions()->oldest('revision')->value('created_at'));

        return \Carbon\Carbon::parse($first ?? $this->submitted_at)->gt($this->requirement->due_at);
    }

    protected $table = 'progress_submissions';

    protected $fillable = [
        'report_category',
        'internship_placement_id',
        'submission_requirement_id',
        'kind',
        'week_start',
        'title',
        'activities',
        'tasks',
        'learning',
        'challenges',
        'document_path',
        'original_name',
        'status',
        'submitted_at',
    ];

    protected $hidden = ['document_path', 'original_name', 'company_verification'];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'submitted_at' => 'datetime',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'internship_placement_id');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(SubmissionRequirement::class, 'submission_requirement_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SubmissionVersion::class, 'progress_submission_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SubmissionAttachment::class, 'progress_submission_id')->where('is_current', true)->orderBy('id');
    }
}
