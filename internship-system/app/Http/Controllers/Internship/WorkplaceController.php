<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Controllers\Internship;

use App\Core\Gate;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Models\InternshipApplication;

class WorkplaceController extends Controller
{
    public function interview(Request $request, InternshipApplication $application)
    {
        Gate::authorize('companyResponse', $application);

        return redirect()->route('applications.show', $application)
            ->with('status', 'Offer an available interview time below for the student to book.');
    }
}