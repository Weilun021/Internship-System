<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportAssignment extends Model
{
    protected $fillable = ['supervisor_id', 'training_session_id', 'title', 'description', 'due_at', 'revision', 'report_items'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'revision' => 'integer', 'report_items' => 'array'];
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(SubmissionRequirement::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }
}
