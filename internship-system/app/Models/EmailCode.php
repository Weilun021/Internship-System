<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Models;

use App\Enums\EmailCodePurpose;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailCode extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'purpose', 'code_hash', 'attempts', 'expires_at', 'sent_at'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'purpose' => EmailCodePurpose::class,
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
