<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubmissionVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'progress_submission_id',
        'revision',
        'content',
        'document_path',
        'original_name',
        'created_at',
    ];

    protected $hidden = ['document_path', 'original_name'];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ProgressSubmission::class, 'progress_submission_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(SubmissionReview::class);
    }

    public function attachments(): BelongsToMany
    {
        return $this->belongsToMany(SubmissionAttachment::class, 'submission_version_attachments')->orderBy('submission_attachments.id');
    }
}
