<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupervisorCapacity extends Model
{
    public const DEFAULT_CAPACITY = 10;

    public const MAX_CAPACITY = 100;

    protected $fillable = ['training_session_id', 'capacity'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }
}
