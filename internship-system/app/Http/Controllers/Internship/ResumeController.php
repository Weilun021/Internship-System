<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Controllers\Internship;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\StoreResumeRequest;
use App\Models\InternshipOpportunity;
use App\Models\StudentResume;
use App\Services\Internship\PrivateDocumentService;
use App\Services\Internship\ResumeService;

class ResumeController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Student, 403);

        return view('internship.resumes.index', ['resumes' => StudentResume::where('user_id', $request->user()->id)->latest()->latest('id')->paginate(10)]);
    }

    public function store(StoreResumeRequest $request, ResumeService $resumes)
    {
        $data = $request->validated();
        $opportunity = ! empty($data['opportunity_id'])
            ? InternshipOpportunity::readable()->findOrFail($data['opportunity_id']) : null;
        $saved = $resumes->store($request->user(), $data);

        if ($opportunity) {
            return redirect(route('opportunities.show', $opportunity).'#apply')
                ->with('apply_resume_id', $saved->last()->id)->with('status', 'Resume saved. Continue your application.');
        }

        return back()->with('status', 'Resumes saved.');
    }

    public function download(Request $request, StudentResume $resume, PrivateDocumentService $documents)
    {
        abort_unless($request->user()->role === UserRole::Student && $resume->user_id === $request->user()->id, 403);

        return $documents->respond($request, $resume->document_path, $resume->user_id, $resume->displayName(), route('resumes.index'));
    }
}
