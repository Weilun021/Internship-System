<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Models\AssessmentResult;
use App\Models\InternshipEvaluation;
use App\Models\InternshipOpportunity;
use App\Models\ProgressSubmission;
use App\Services\Internship\RecordAccess;

class ReportingServiceController extends Controller
{
    public function placements(Request $request, RecordAccess $access)
    {
        return $this->success($request, ['applications' => $access->applications($request->user())->count(),
            'placements' => $access->placements($request->user())->count(),
            'completed' => $access->placements($request->user())->where('lifecycle_status', 'completed')->count()]);
    }

    public function progress(Request $request, RecordAccess $access)
    {
        abort_if($request->user()->role === UserRole::Company, 403);
        $query = ProgressSubmission::whereIn('internship_placement_id', $access->placements($request->user())->select('internship_placements.id'));

        return $this->success($request, ['submitted' => (clone $query)->where('status', 'submitted')->count(),
            'approved' => (clone $query)->where('status', 'approved')->count(), 'corrections' => (clone $query)->where('status', 'changes_requested')->count()]);
    }

    public function evaluations(Request $request, RecordAccess $access)
    {
        abort_if($request->user()->role === UserRole::Company, 403);
        $query = InternshipEvaluation::where('reviewer_type', 'academic')->whereIn('internship_placement_id', $access->placements($request->user())->select('internship_placements.id'));
        if ($request->user()->role === UserRole::Student) {
            $query->whereIn('internship_placement_id', AssessmentResult::whereNotNull('released_at')->select('internship_placement_id'));
        }

        return $this->success($request, ['requested' => (clone $query)->count(), 'submitted' => (clone $query)->where('status', 'submitted')->count(),
            'overdue' => (clone $query)->where('status', 'draft')->where('due_at', '<', now())->count()]);
    }

    public function company(Request $request, RecordAccess $access)
    {
        abort_unless($request->user()->role === UserRole::Company, 403);

        return $this->success($request, [
            'companyUserId' => $request->user()->id,
            'openVacancies' => InternshipOpportunity::whereHas('company', fn ($q) => $q->where('user_id', $request->user()->id))->openListings()->count(),
            'interns' => $access->placements($request->user())->count(),
        ]);
    }
}
