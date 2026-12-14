<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternshipEvaluation extends Model
{
    protected $fillable = [
        'internship_placement_id',
        'assessment_scheme_id',
        'reviewer_id',
        'reviewer_type',
        'status',
        'scores',
        'criterion_comments',
        'feedback',
        'score_micros',
        'submitted_at',
        'due_at',
    ];

    protected function casts(): array
    {
        return [
            'scores' => 'array',
            'criterion_comments' => 'array',
            'score_micros' => 'integer',
            'submitted_at' => 'datetime',
            'due_at' => 'datetime',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'internship_placement_id');
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(AssessmentScheme::class, 'assessment_scheme_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id')->withTrashed();
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(EvaluationRevision::class);
    }
}
