<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternshipOpportunity extends Model
{
    protected $fillable = [
        'working_arrangement', 'working_hours', 'starts_on', 'ends_on', 'training_session_id', 'allowance', 'requirements', 'required_skills', 'duration', 'application_question',
        'company_id',
        'title',
        'location',
        'description',
        'status',
        'closing_date',
        'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date', 'ends_on' => 'date', 'closing_date' => 'date',
            'last_checked_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(InternshipApplication::class);
    }

    public function scopeOpenListings(Builder $query): Builder
    {
        return $query->where('status', 'open')
            ->where(fn ($dates) => $dates->whereNull('closing_date')->orWhereDate('closing_date', '>=', now('Asia/Kuala_Lumpur')->toDateString()));
    }

    public function scopeClosedListings(Builder $query): Builder
    {
        return $query->where(fn ($closed) => $closed->where('status', 'closed')
            ->orWhere(fn ($expired) => $expired->where('status', 'open')
                ->whereDate('closing_date', '<', now('Asia/Kuala_Lumpur')->toDateString())));
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->openListings()->whereNotNull('last_checked_at')
            ->whereHas('company', fn ($company) => $company->where('verification_status', 'approved')
                ->where('recruiting_status', 'recruiting')->whereNotNull('last_checked_at')
                ->whereHas('contact', fn ($contact) => $contact->where('status', AccountStatus::Active)->where('role', UserRole::Company)));
    }

    public function scopeReadable(Builder $query): Builder
    {
        return $query->whereIn('status', ['open', 'closed'])->whereNotNull('last_checked_at')
            ->whereHas('company', fn ($company) => $company->where('verification_status', 'approved')
                ->whereHas('contact', fn ($contact) => $contact->where('status', AccountStatus::Active)->where('role', UserRole::Company)));
    }

    public function closingDatePassed(): bool
    {
        return $this->closing_date !== null
            && $this->closing_date->toDateString() < now('Asia/Kuala_Lumpur')->toDateString();
    }

    public function eligible(): bool
    {
        return $this->exists && self::available()->whereKey($this->id)->exists();
    }
}
