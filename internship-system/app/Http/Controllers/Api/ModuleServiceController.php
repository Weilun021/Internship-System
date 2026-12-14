<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http\Controllers\Api;

use App\Core\Gate;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Models\InternshipOpportunity;
use App\Models\InternshipPlacement;
use App\Models\User;

class ModuleServiceController extends Controller
{
    public function opportunity(Request $request, InternshipOpportunity $opportunity)
    {
        abort_unless($request->user()->role === UserRole::Student, 403);
        abort_if($opportunity->status === 'external', 403);
        $opportunity->load('company.contact');

        return $this->success($request, [
            'opportunityId' => $opportunity->id, 'companyId' => $opportunity->company_id,
            'recruitingStatus' => $opportunity->company->recruiting_status, 'opportunityStatus' => $opportunity->status,
            'closingDate' => $opportunity->closing_date?->toDateString(),
            'lastCheckedAt' => $opportunity->last_checked_at?->utc()->format('Y-m-d H:i:s'),
            'eligible' => $opportunity->eligible() && $request->user()->cohort?->acceptsApplications(),
        ]);
    }

    public function account(Request $request, User $account)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);

        return $this->success($request, [
            'accountId' => $account->id, 'role' => $account->role->value,
            'eligible' => $account->status === AccountStatus::Active,
        ]);
    }

    public function placement(Request $request, InternshipPlacement $placement)
    {
        Gate::forUser($request->user())->authorize('viewProgress', $placement);
        $requirements = $placement->requirements()->where('kind', 'report')->with('submission')->get();
        $complete = function (string $kind) use ($requirements): ?bool {
            $required = $requirements->where('kind', $kind);

            return $required->isEmpty() ? null : $required->every(fn ($item) => $item->submission?->status === 'approved');
        };

        return $this->success($request, [
            'placementId' => $placement->id, 'studentId' => $placement->student_id, 'companyId' => $placement->company_id,
            'lifecycleStatus' => $placement->lifecycle_status, 'academicSupervisorId' => $placement->supervisor_id,
            'companySupervisorId' => $placement->company->user_id, 'logbookComplete' => $complete('logbook'),
            'reportComplete' => $complete('report'), 'startsOn' => $placement->starts_on->toDateString(),
            'endsOn' => $placement->ends_on->toDateString(),
        ]);
    }

    public function accountPlacements(Request $request, User $account)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);

        return $this->success($request, [
            'accountId' => $account->id,
            'placements' => InternshipPlacement::where('student_id', $account->id)->orderByDesc('starts_on')
                ->get(['id', 'training_period', 'lifecycle_status'])->map(fn ($p) => [
                    'placementId' => $p->id, 'trainingPeriod' => $p->training_period, 'lifecycleStatus' => $p->lifecycle_status,
                ])->all(),
        ]);
    }

    public function progress(Request $request, InternshipPlacement $placement)
    {
        Gate::forUser($request->user())->authorize('viewProgress', $placement);

        return $this->success($request, [
            'placementId' => $placement->id,
            'submitted' => $placement->submissions()->where('kind', 'report')->where('status', 'submitted')->count(),
            'approved' => $placement->submissions()->where('kind', 'report')->where('status', 'approved')->count(),
            'missing' => $placement->requirements()->where('kind', 'report')->where('due_at', '<', now())->whereDoesntHave('submission',
                fn ($q) => $q->whereNotNull('submitted_at'))->count(),
        ]);
    }
}
