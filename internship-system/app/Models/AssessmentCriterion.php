<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentCriterion extends Model
{
    protected $table = 'assessment_criteria';

    protected $fillable = [
        'assessment_scheme_id',
        'reviewer_type',
        'label',
        'description',
        'position',
        'weight',
        'maximum_score',
        'rating_options',
    ];

    protected function casts(): array
    {
        return [
            'rating_options' => 'array',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(AssessmentScheme::class, 'assessment_scheme_id');
    }
}
