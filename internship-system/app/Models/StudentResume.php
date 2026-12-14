<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentResume extends Model
{
    protected $fillable = [
        'user_id',
        'document_path',
        'original_name',
    ];

    protected $hidden = ['document_path'];

    public function displayName(): string
    {
        return $this->original_name ?: 'Earlier resume.pdf';
    }

    public function isPdf(): bool
    {
        return str_ends_with($this->document_path, '.pdf');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
