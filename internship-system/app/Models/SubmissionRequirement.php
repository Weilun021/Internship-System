<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubmissionRequirement extends Model
{
    public function messages(): HasMany
    {
        return $this->hasMany(ReportMessage::class, 'submission_requirement_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ReportMessage::class, 'submission_requirement_id')->latestOfMany();
    }

    protected $fillable = [
        'report_assignment_id',
        'report_item_key',
        'description',
        'internship_placement_id',
        'submission_template_id',
        'created_by',
        'kind',
        'report_category',
        'title',
        'week_start',
        'due_at',
    ];

    public function usesReportAttachments(): bool
    {
        return $this->report_category === 'combined' || $this->report_item_key !== null;
    }

    public function reportSections(): array
    {
        return $this->report_category === 'combined' ? ProgressReport::FILE_LIMITS
            : array_intersect_key(ProgressReport::FILE_LIMITS, [$this->report_category => true]);
    }

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'due_at' => 'datetime',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'internship_placement_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ReportAssignment::class, 'report_assignment_id');
    }

    public function submission(): HasOne
    {
        return $this->hasOne(ProgressSubmission::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(SubmissionTemplate::class, 'submission_template_id');
    }
}
