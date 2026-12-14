<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentResource extends Model
{
    protected $fillable = ['uploaded_by', 'training_session_id', 'faculty', 'category', 'title', 'description', 'original_name', 'document_path', 'extension'];

    protected $hidden = ['document_path'];

    public const CATEGORIES = [
        'acceptance' => 'Company Acceptance Letter',
        'indemnity' => 'Indemnity Letter',
        'parent_acknowledgement' => 'Parent Acknowledgement Form',
        'assessment' => 'Company Supervisor Evaluation Form',
        'progress_report' => 'Progress report template',
        'final_report' => 'Final report template',
        'support_letter' => 'Student Support Letter',
    ];

    public function files(): HasMany
    {
        return $this->hasMany(StudentResourceFile::class)->orderBy('id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }
}
