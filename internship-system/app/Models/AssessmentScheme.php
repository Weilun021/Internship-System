<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentScheme extends Model
{
    protected $fillable = [
        'training_session_id',
        'name',
        'academic_weight',
        'status',
        'supervisor_only',
        'scoring_method',
        'description',
        'point_based',
        'publication_number',
    ];

    protected $hidden = ['company_weight'];

    protected function casts(): array
    {
        return ['supervisor_only' => 'boolean', 'point_based' => 'boolean'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(AssessmentCriterion::class)->orderBy('position')->orderBy('id');
    }
}
