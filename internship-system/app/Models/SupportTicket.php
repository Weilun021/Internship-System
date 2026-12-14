<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicket extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['attachment_path', 'attachments'];

    protected function casts(): array
    {
        return ['attachments' => 'array'];
    }

    public function documents(): array
    {
        if (is_array($this->attachments) && $this->attachments !== []) {
            return array_values($this->attachments);
        }

        return $this->attachment_path
            ? [['path' => $this->attachment_path, 'name' => $this->attachment_name]]
            : [];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
