<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Controllers\Auth;

use App\Enums\Branch;
use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\RedirectResponse;
use App\Http\Request;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\TrainingSession;
use App\Services\Auth\RegistrationService;
use App\Support\EmailVerification;
use App\View\View;

class RegistrationController extends Controller
{
    public function create(Request $request): View
    {
        $isCompany = $request->query('account_type', $request->old('account_type')) === UserRole::Company->value;

        $choices = $isCompany ? collect() : TrainingSession::acceptingApplications()
            ->orderBy('starts_on')->get(['id', 'name', 'starts_on', 'ends_on']);

        return view('auth.register', [
            'isCompany' => $isCompany,
            'nameLabel' => $isCompany ? 'HR representative name' : 'Full name',
            'submitLabel' => $isCompany ? 'Create company account' : 'Create student account',
            'faculties' => Faculty::cases(),
            'branches' => Branch::cases(),
            'cohorts' => $choices->pluck('name', 'id'),
            'cohortPeriods' => $choices->mapWithKeys(fn ($cohort) => [$cohort->id => \App\Support\StudentInternshipPeriod::forCohort($cohort)])->all(),
        ]);
    }

    public function store(RegisterRequest $request, RegistrationService $registrations): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->forget('verification');
        if (! EmailVerification::required()) {
            $registrations->registerLocallyWithoutVerification($request->validated());

            return redirect()->route('login')
                ->with('status', 'You can now try signing in. If you already have an account, use your existing password or reset it.');
        }

        $token = $registrations->begin($request->validated());
        $request->session()->put('verification.email', $request->validated('email'));
        $request->session()->put('verification.registration', $token);

        return redirect()->route('verification.notice')
            ->with('status', RegistrationService::NOTICE);
    }
}
