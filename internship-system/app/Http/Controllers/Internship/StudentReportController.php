<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Controllers\Internship;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Models\AssessmentResult;

class StudentReportController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Student, 403);

        return redirect()->route('logbooks.index');
    }

    public function results(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Student, 403);

        return view('assessment.results.index', ['results' => AssessmentResult::whereNotNull('released_at')
            ->whereHas('placement', fn ($query) => $query->where('student_id', $request->user()->id))
            ->with('placement.company')->latest()->paginate(20)]);
    }
}
