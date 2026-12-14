<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Controllers;

use App\Enums\Branch;
use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Http\RedirectResponse;
use App\Http\Request;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\CandidateProfile;
use App\Support\PhoneNumber;
use App\Support\ProfileSkills;
use App\Support\StudentInternshipPeriod;
use App\Support\SupportContact;
use App\Support\WorkflowRules;
use App\Validation\Rule;
use App\View\View;
use Illuminate\Database\Capsule\Manager as DB;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return $this->profileView($request, false);
    }

    public function form(Request $request): View
    {
        return $this->profileView($request, true);
    }

    private function profileView(Request $request, bool $isEditing): View
    {
        $choices = TrainingSession::acceptingApplications()
            ->orderBy('starts_on')->get(['id', 'name', 'starts_on', 'ends_on']);

        return view('profile.edit', ['user' => $request->user(), 'isEditing' => $isEditing,
            'missedCohort' => app(\App\Services\Internship\CohortEligibilityService::class)->noticeFor($request->user()),
            'skillItems' => ProfileSkills::items($request->user()->skills),
            'cohorts' => $choices->pluck('name', 'id'),
            'cohortPeriods' => $choices->mapWithKeys(fn ($cohort) => [$cohort->id => StudentInternshipPeriod::forCohort($cohort)])->all(),
            'internshipPeriod' => StudentInternshipPeriod::forStudent($request->user())]);
    }

    public function update(Request $request): RedirectResponse
    {
        app(\App\Services\Internship\CohortEligibilityService::class)->refreshStudent($request->user());
        $isSupervisor = $request->user()->role === UserRole::Supervisor;
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', \App\Support\PersonName::withoutNumbers()],
            'phone_number' => $isSupervisor || $request->user()->role === UserRole::Student
                ? ['required', 'string', PhoneNumber::RULE]
                : ['sometimes', 'required', 'string', PhoneNumber::RULE],
            'education' => $request->user()->role === UserRole::Student ? ['required', 'string', 'max:2000'] : ['prohibited'],
            'skills' => $request->user()->role === UserRole::Student ? ['required', 'string', 'max:2000'] : ['prohibited'],
            ...($request->user()->role === UserRole::Student ? CandidateProfile::rules($request->user(), true) : []),
            'role' => ['prohibited'],
            'status' => ['prohibited'],
            'email' => ['prohibited'],
            'created_by' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'profile_photo_path' => ['prohibited'],
            'student_id' => ['prohibited'],
            'faculty' => match (true) {
                $request->user()->role === UserRole::Student && $request->user()->faculty === null => ['sometimes', 'required', Rule::enum(Faculty::class)],
                default => ['prohibited'],
            },
            'branch' => match (true) {
                $request->user()->role === UserRole::Student && $request->user()->branch === null => ['sometimes', 'required', Rule::enum(Branch::class)],
                default => ['prohibited'],
            },
            'training_session_id' => $request->user()->role === UserRole::Student && $request->user()->training_session_id === null
                ? ['sometimes', 'required', 'integer', Rule::exists('training_sessions', 'id')->where(fn ($query) => $query->where('status', 'open')->whereDate('starts_on', '>', \App\Support\RecruitmentDates::today()))] : ['prohibited'],
        ], [
            'name.required' => 'Enter your full name.',
            'phone_number.required' => 'Enter your phone number.',
            'phone_number.regex' => 'Use 10 or 11 digits starting with 0, for example 0123456789. No spaces, symbols or country code.',
            'education.required' => 'Enter your educational qualifications.',
            'skills.required' => 'Add at least one technical skill.',
            'cgpa.required' => 'Enter your CGPA.',
            'cgpa.between' => 'CGPA cannot be below 2.00 or above 4.00.',
            'cgpa.decimal' => 'Use no more than two decimal places for your CGPA.',
            'faculty.required' => 'Select your faculty.',
            'branch.required' => 'Select your branch.',
            'training_session_id.required' => 'Select your cohort.',
        ]);

        if ($request->user()->role === UserRole::Student) {
            $validated = CandidateProfile::updates($validated);
        }
        $validated['name'] = trim($validated['name']);
        if (array_key_exists('skills', $validated) && $validated['skills'] !== $request->user()->skills) {
            $validated['skills'] = ProfileSkills::normalise($validated['skills']);
        }
        DB::transaction(function () use ($request, $validated): void {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->role === $request->user()->role, 403);
            foreach (['faculty', 'branch', 'training_session_id'] as $field) {
                if (isset($validated[$field])) {
                    WorkflowRules::check($user->role === UserRole::Student && $user->$field === null,
                        'This academic detail has already been set.', $field);
                    if ($field === 'training_session_id') {
                        $cohort = TrainingSession::whereKey($validated[$field])->lockForUpdate()->first();
                        WorkflowRules::check($cohort?->acceptsApplications(),
                            'Select an open cohort whose internship has not started.', 'training_session_id');
                    }
                    $user->$field = $validated[$field];
                }
            }
            if ($user->role === UserRole::Student && $user->training_session_id) {
                $cohort = TrainingSession::whereKey($user->training_session_id)->lockForUpdate()->firstOrFail();
                StudentInternshipPeriod::syncProfileDates($user, $cohort);
            }
            $user->fill(collect($validated)->except(['faculty', 'branch', 'training_session_id'])->all())->save();
        }, 3);
        $request->user()->refresh();

        return redirect()->route($request->user()->role === UserRole::Student && ! CandidateProfile::complete($request->user()) ? 'profile.form' : 'profile.edit')
            ->with('status', 'Your profile information has been updated successfully.');
    }

    public function support(): View
    {
        $supportEmail = SupportContact::email();
        $supportLink = SupportContact::composeUrl('Internship portal account correction');

        return view('profile.support', compact('supportEmail', 'supportLink'));
    }

}
