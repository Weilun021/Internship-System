<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    public const REGISTRATION_NUMBER_PATTERN = '/\A[0-9]{12}\z/';

    protected $fillable = [
        'address', 'industry', 'website', 'description', 'registration_number', 'registration_document_path', 'registration_document_name', 'verification_status',
        'verification_comment', 'verified_by', 'verified_at',
        'user_id',
        'name',
        'recruiting_status',
        'last_checked_at',
    ];

    protected $hidden = ['registration_document_path', 'registration_document_name'];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(InternshipOpportunity::class);
    }
}
