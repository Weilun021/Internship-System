<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Models;

use App\Core\Gate;
use App\Core\Hash;
use App\Enums\AccountStatus;
use App\Enums\Branch;
use App\Enums\EmailCodePurpose;
use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Mail\NotificationMailer;
use App\Services\Auth\EmailCodeService;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Model as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'phone_number',
        'education',
        'skills',
        'university', 'course', 'cgpa', 'preferred_positions', 'preferred_location', 'available_from', 'available_until',
        'portfolio_url', 'github_url', 'linkedin_url', 'talent_resume_id',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
        'profile_photo_path',
        'student_id',
        'faculty',
        'branch',
        'training_session_id',
        'registration_verification_required',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'registration_verification_required' => 'boolean',
            'role' => UserRole::class,
            'status' => AccountStatus::class,
            'faculty' => Faculty::class,
            'branch' => Branch::class,
        ];
    }

    public function setPasswordAttribute(string $value): void
    {
        $this->attributes['password'] = password_get_info($value)['algo'] !== null ? $value : Hash::make($value);
    }

    public function getAuthIdentifier(): int
    {
        return $this->id;
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function markEmailAsVerified(): bool
    {
        return $this->forceFill(['email_verified_at' => now()])->save();
    }

    public function can(string $ability, mixed $arguments): bool
    {
        return Gate::forUser($this)->allows($ability, $arguments);
    }

    public function cannot(string $ability, mixed $arguments): bool
    {
        return ! $this->can($ability, $arguments);
    }

    public function notify(object $notification): void
    {
        app(NotificationMailer::class)->send($this, $notification);
    }

    public function needsSupervisorProfile(): bool
    {
        return $this->role === UserRole::Supervisor && (
            ! PhoneNumber::valid($this->phone_number)
        );
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(InternshipApplication::class, 'student_id');
    }

    public function resumes(): HasMany
    {
        return $this->hasMany(StudentResume::class);
    }

    public function uploadedResources(): HasMany
    {
        return $this->hasMany(StudentResource::class, 'uploaded_by');
    }

    public function savedOpportunities(): HasMany
    {
        return $this->hasMany(SavedOpportunity::class);
    }

    public function savedSearches(): HasMany
    {
        return $this->hasMany(SavedSearch::class);
    }

    public function preference(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(UserAlert::class);
    }

    public function reportRuns(): HasMany
    {
        return $this->hasMany(ReportRun::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'student_id');
    }

    public function supervisorAssignments(): HasMany
    {
        return $this->hasMany(SupervisorAssignment::class, 'supervisor_id');
    }

    public function supervisorCapacities(): HasMany
    {
        return $this->hasMany(SupervisorCapacity::class, 'supervisor_id');
    }

    public function supervisedPlacements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'supervisor_id');
    }

    public function emailCodes(): HasMany
    {
        return $this->hasMany(EmailCode::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function createdAccounts(): HasMany
    {
        return $this->hasMany(self::class, 'created_by');
    }

    public function sendEmailVerificationNotification(): void
    {
        app(EmailCodeService::class)->send($this, EmailCodePurpose::VerifyEmail);
    }
}
