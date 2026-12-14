<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationRevision extends Model
{
    protected $fillable = [
        'internship_evaluation_id',
        'actor_id',
        'scores',
        'criterion_comments',
        'feedback',
        'action',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'scores' => 'array',
            'criterion_comments' => 'array',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(InternshipEvaluation::class, 'internship_evaluation_id');
    }
}
