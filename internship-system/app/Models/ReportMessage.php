<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['submission_requirement_id', 'sender_id', 'recipient_id', 'kind', 'body', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(SubmissionRequirement::class, 'submission_requirement_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id')->withTrashed();
    }
}
