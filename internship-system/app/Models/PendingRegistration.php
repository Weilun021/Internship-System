<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingRegistration extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['id', 'email', 'payload', 'code_hash'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'attempts' => 'integer', 'sent_at' => 'datetime', 'expires_at' => 'datetime'];
    }
}
