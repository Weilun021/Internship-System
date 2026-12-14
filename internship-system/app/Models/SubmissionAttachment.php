<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SubmissionAttachment extends Model
{
    protected $fillable = ['progress_submission_id', 'report_section', 'document_path', 'original_name', 'is_current'];

    protected $hidden = ['document_path'];

    protected function casts(): array
    {
        return ['is_current' => 'boolean'];
    }

    public function versions(): BelongsToMany
    {
        return $this->belongsToMany(SubmissionVersion::class, 'submission_version_attachments');
    }
}
