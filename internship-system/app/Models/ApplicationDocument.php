<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationDocument extends Model
{
    protected $fillable = ['internship_application_id', 'uploaded_by', 'kind', 'document_path', 'original_name'];

    protected $hidden = ['document_path', 'original_name'];

    public function application(): BelongsTo
    {
        return $this->belongsTo(InternshipApplication::class, 'internship_application_id');
    }
}
