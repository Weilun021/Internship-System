<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupervisionMeeting extends Model
{
    protected $fillable = [
        'internship_placement_id',
        'internship_application_id',
        'created_by',
        'kind',
        'scheduled_at', 'ends_at', 'method', 'student_reply', 'reply_note',
        'location',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime', 'ends_at' => 'datetime',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'internship_placement_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(InternshipApplication::class, 'internship_application_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
