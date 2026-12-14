<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\InternshipOpportunity;
use App\Models\SubmissionRequirement;
use App\Models\SupervisionMeeting;
use App\Models\User;
use App\Services\Internship\RecordAccess;

class DashboardService
{
    public function dataFor(User $user): array
    {
        $access = app(RecordAccess::class);
        $dashboard = ['recentApplications' => ($user->role === UserRole::Supervisor
            ? $access->placementRequests($user)->latest('request_submitted_at')
            : $access->applications($user)->latest())->limit(5)->get()];

        if ($user->role === UserRole::Student) {
            $dashboard['vacancies'] = InternshipOpportunity::available()->with('company')
                ->whereDoesntHave('applications', fn ($q) => $q->where('student_id', $user->id))->latest('id')->limit(3)->get();
        }
        if ($user->role === UserRole::Company) {
            $own = $access->applications($user);
            $active = (clone $own)->whereNull('withdrawn_at')->whereIn('company_response', ['pending', 'shortlisted']);
            $offers = (clone $own)->where(fn ($query) => $query->whereNotNull('offered_at')->orWhereHas('documents', fn ($q) => $q->where('kind', 'company_offer')));
            $dashboard['hiringCounts'] = [
                'Total applications' => $own->count(),
                'New applications' => (clone $active)->where('company_response', 'pending')->whereNull('hr_reviewed_at')
                    ->whereDoesntHave('latestInterview', fn ($q) => $q->whereIn('status', ['scheduled', 'completed']))->count(),
                'Under review' => (clone $active)->where('company_response', 'pending')->whereNotNull('hr_reviewed_at')
                    ->whereDoesntHave('latestInterview', fn ($q) => $q->whereIn('status', ['scheduled', 'completed']))->count(),
                'Shortlisted students' => (clone $active)->where('company_response', 'shortlisted')->count(),
                'Interviews scheduled' => (clone $active)->whereHas('latestInterview', fn ($q) => $q->where('status', 'scheduled'))->count(),
                'Offers sent' => (clone $offers)->count(),
                'Offers accepted' => (clone $offers)->where('student_decision', 'accepted')->count(),
                'Offers declined' => (clone $offers)->where('student_decision', 'declined')->count(),
            ];
            $dashboard['hiringLinks'] = [];
            foreach (['Total applications' => null, 'New applications' => 'new', 'Under review' => 'review',
                'Shortlisted students' => 'shortlisted', 'Interviews scheduled' => 'interviewing',
                'Offers sent' => 'offers_sent', 'Offers accepted' => 'offer_accepted', 'Offers declined' => 'offer_declined'] as $label => $stage) {
                $dashboard['hiringLinks'][$label] = route('applications.index', $stage ? ['stage' => $stage] : []);
            }
            $dashboard['companyProfile'] = $user->company;
            $ownVacancies = InternshipOpportunity::whereHas('company', fn ($query) => $query->where('user_id', $user->id));
            $dashboard['vacancyCounts'] = collect([
                'open' => (clone $ownVacancies)->openListings()->count(),
                'needs_review' => (clone $ownVacancies)->where('status', 'needs_review')->count(),
                'closed' => (clone $ownVacancies)->closedListings()->count(),
            ]);
            $dashboard['upcomingInterviews'] = SupervisionMeeting::with(['application.student', 'application.opportunity'])
                ->whereHas('application.opportunity.company', fn ($query) => $query->where('user_id', $user->id))
                ->where('status', 'scheduled')->where('scheduled_at', '>=', now())
                ->orderBy('scheduled_at')->limit(5)->get();
        }
        if ($user->role !== UserRole::Admin) {
            $requirements = $user->role === UserRole::Company ? collect()
                : SubmissionRequirement::with(['placement.student', 'placement.session', 'submission'])
                    ->where('kind', 'report')
                    ->whereIn('internship_placement_id', $access->placements($user)->select('internship_placements.id'))
                    ->whereDoesntHave('submission', fn ($q) => $q->where('status', 'approved'))
                    ->orderBy('due_at')->limit(6)->get();
            $followUpOptions = [];
            $followUps = app(\App\Services\Internship\ReportFollowUpService::class);
            if ($user->role === UserRole::Supervisor && $followUps->enabled()) {
                foreach ($requirements as $requirement) {
                    $canAlert = $followUps->canFollowUp($user, $requirement);
                    $followUpOptions[$requirement->id] = ['canAlert' => $canAlert,
                        'canMessage' => $followUps->canMessage($user, $requirement),
                        'alertSentToday' => $canAlert && $followUps->alertSentToday($user, $requirement)];
                }
            }
            return $dashboard + [
                'reportFollowUps' => $followUpOptions,
                'activityCounts' => [
                    [
                        'label' => $user->role === UserRole::Supervisor ? 'Placement reviews' : 'Applications',
                        'value' => $user->role === UserRole::Supervisor ? $access->placementRequests($user)->count() : $access->applications($user)->count(),
                        'route' => 'applications.index',
                    ],
                    [
                        'label' => $user->role === UserRole::Company ? 'Interns' : 'Placements',
                        'value' => $access->placements($user)->count(),
                        'route' => 'placements.index',
                    ],
                    [
                        'label' => 'Unread updates',
                        'value' => app(\App\Services\Notifications\UserAlertService::class)->unreadCount($user),
                        'route' => 'notices.index',
                    ],
                ],
                'upcomingRequirements' => $requirements,
            ];
        }

        $roleCounts = User::query()
            ->select('role')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return $dashboard + [
            'statistics' => [
                ['label' => 'Student accounts', 'value' => (int) $roleCounts->get(UserRole::Student->value, 0), 'icon' => 'students', 'url' => route('admin.accounts.index', ['group' => 'student'])],
                ['label' => 'Company accounts', 'value' => (int) $roleCounts->get(UserRole::Company->value, 0), 'icon' => 'company', 'url' => route('admin.accounts.index', ['group' => 'company'])],
                ['label' => 'Supervisors', 'value' => (int) $roleCounts->get(UserRole::Supervisor->value, 0), 'icon' => 'supervisor', 'url' => route('admin.supervisors.index')],
                ['label' => 'Active accounts', 'value' => User::where('status', AccountStatus::Active)->count(), 'icon' => 'shield', 'url' => route('admin.accounts.active')],
            ],
            'recentAccounts' => User::query()
                ->select(['id', 'name', 'role', 'status', 'created_at'])
                ->latest()->latest('id')->limit(5)->get(),
            'recentSupervisors' => User::query()
                ->select(['id', 'name', 'status', 'created_at'])
                ->where('role', UserRole::Supervisor)
                ->latest()->latest('id')->limit(3)->get(),
        ];
    }
}
