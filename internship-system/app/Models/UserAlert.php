<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Models;

use App\Enums\UserRole;
use App\Support\ActionAlertRules;
use App\Support\NotificationTaskRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAlert extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'route_name',
        'record_id',
        'read_at',
        'actor_id',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }

    public function scopeAvailable(Builder $query): Builder
    {
        // Hide retired alerts without deleting their history.
        return $query->where(fn ($rows) => $rows->where('route_name', '!=', 'applications.show')->orWhere('title', '!=', 'New application message'))
            ->where(function ($roles): void {
                foreach (UserRole::cases() as $role) {
                    $roles->orWhere(fn ($rows) => $rows->whereIn('user_id', User::where('role', $role)->select('id'))
                        ->where(fn ($actions) => ActionAlertRules::apply($actions, $role)));
                }
            })
            ->whereNotIn('route_name', [
            'work-logbooks.show', 'work-logbooks.verify', 'work-logbooks.document',
        ])->where(fn ($query) => $query->whereNotIn('route_name', ['evaluations.index', 'evaluations.show'])
            ->orWhereNotIn('user_id', User::where('role', UserRole::Company)->select('id')))
            ->where(fn ($query) => $query->where('route_name', '!=', 'applications.show')
                ->orWhereNotIn('title', ['Offer response deadline passed', 'Offer response due within 24 hours']))
            ->where(fn ($query) => $query->where('route_name', '!=', 'placements.show')
                ->orWhere(fn ($query) => $query->where('title', 'not like', 'Due soon:%')->where('title', 'not like', 'Overdue:%')))
            ->where(fn ($query) => $query->where('route_name', '!=', 'evaluations.show')
                ->orWhere('title', 'not like', 'Assessment deadline · %'))
            ->where(fn ($tasks) => NotificationTaskRules::apply($tasks));
    }

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }
}
