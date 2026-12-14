<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Core\Gate;
use App\Models\InternshipApplication;
use App\Models\InterviewSlot;
use App\Models\SupervisionMeeting;
use App\Models\User;
use App\Models\WorkflowEvent;
use App\Notifications\RecruitmentUpdate;
use App\Services\Notifications\UserAlertService;
use App\Support\PhoneNumber;
use App\Support\WorkflowRules;
use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

class InterviewBookingService
{
    private function checkContact(string $method, mixed $contact): void
    {
        WorkflowRules::check($method !== 'Phone' || PhoneNumber::valid($contact),
            PhoneNumber::ERROR, 'location');
    }

    private function lockParticipants(InternshipApplication $application): void
    {
        // Lock participants to prevent conflicting bookings across applications.
        User::whereIn('id', [$application->student_id, $application->opportunity->company->user_id])
            ->orderBy('id')->lockForUpdate()->get();
    }

    private function open(InternshipApplication $application): void
    {
        WorkflowRules::writable($application->session);
        WorkflowRules::check(! $application->withdrawn_at && ! $application->placement()->exists()
            && in_array($application->company_response, ['pending', 'shortlisted'], true), 'This application is closed for interviews.');
    }

    private function checkTime(CarbonImmutable $start, CarbonImmutable $end): void
    {
        WorkflowRules::check($start->isFuture() && $end->gt($start) && $start->diffInMinutes($end) <= 240,
            'Choose a future interview lasting up to four hours.', 'starts_at');
    }

    private function conflict(InternshipApplication $application, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $meetings = SupervisionMeeting::where('status', 'scheduled')
            ->where('internship_application_id', '!=', $application->id)
            ->where('scheduled_at', '<', $end)
            ->where(function ($q) use ($application) {
                $q->where('created_by', $application->opportunity->company->user_id)
                    ->orWhereHas('application', fn ($a) => $a->where('student_id', $application->student_id));
            })->lockForUpdate()->get();
        foreach ($meetings as $meeting) {
            $finish = $meeting->ends_at ?? $meeting->scheduled_at->copy()->addMinutes(30);
            WorkflowRules::check($finish->lte($start), 'This time overlaps another interview. Choose another slot.', 'starts_at');
        }
    }

    public function offer(User $actor, InternshipApplication $application, array $data): void
    {
        DB::transaction(function () use ($actor, $application, $data) {
            $this->lockParticipants($application);
            $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('companyResponse', $application);
            $this->open($application);
            $this->checkContact($data['method'], $data['location'] ?? null);
            $start = CarbonImmutable::parse($data['starts_at'], 'Asia/Kuala_Lumpur')->utc();
            $end = CarbonImmutable::parse($data['ends_at'], 'Asia/Kuala_Lumpur')->utc();
            $this->checkTime($start, $end);
            WorkflowRules::check(InterviewSlot::where('internship_application_id', $application->id)->where('status', 'offered')->where('starts_at', '>', now())->lockForUpdate()->get()->count() < 10,
                'Keep up to ten available slots per application.');
            $this->conflict($application, $start, $end);
            InterviewSlot::create(['internship_application_id' => $application->id, 'created_by' => $actor->id,
                'starts_at' => $start, 'ends_at' => $end, 'method' => $data['method'], 'location' => $data['location'] ?? '',
                'instructions' => $data['instructions'] ?? null]);
            app(UserAlertService::class)->send([$application->student_id], 'Choose an interview time', 'applications.show', $application->id, $actor);
        }, 3);
    }

    public function book(User $student, InternshipApplication $application, int $slotId): void
    {
        DB::transaction(function () use ($student, $application, $slotId) {
            $this->lockParticipants($application);
            $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($student)->authorize('studentDecision', $application);
            $this->open($application);
            WorkflowRules::check(! $application->interviews()->where('status', 'scheduled')->exists(),
                'Your interview is already confirmed. Contact HR in the application chat to arrange a change.');
            $slot = InterviewSlot::where('internship_application_id', $application->id)->lockForUpdate()->findOrFail($slotId);
            WorkflowRules::check($slot->status === 'offered', 'This slot is no longer available.');
            $this->checkContact($slot->method, $slot->location);
            $this->checkTime($slot->starts_at, $slot->ends_at);
            $this->conflict($application, $slot->starts_at, $slot->ends_at);
            $this->replace($application, [
                'scheduled_at' => $slot->starts_at, 'ends_at' => $slot->ends_at, 'created_by' => $slot->created_by,
                'method' => $slot->method, 'location' => $slot->location, 'notes' => $slot->instructions, 'student_reply' => 'confirmed',
            ], actor: $student);
            $slot->update(['status' => 'booked']);
            InterviewSlot::where('internship_application_id', $application->id)->where('status', 'offered')->update(['status' => 'cancelled']);
        }, 3);
    }

    public function reschedule(User $actor, InternshipApplication $application, int $meetingId, array $data): string
    {
        return DB::transaction(function () use ($actor, $application, $meetingId, $data): string {
            $this->lockParticipants($application);
            $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('companyResponse', $application);
            $this->open($application);
            $meeting = $application->interviews()->lockForUpdate()->findOrFail($meetingId);
            WorkflowRules::check($meeting->status === 'scheduled' && $meeting->scheduled_at->isFuture(),
                'This booking has changed or already started. Reload the application.');
            $this->checkContact($data['method'], $data['location'] ?? null);
            $start = CarbonImmutable::parse($data['starts_at'], 'Asia/Kuala_Lumpur')->utc();
            $end = CarbonImmutable::parse($data['ends_at'], 'Asia/Kuala_Lumpur')->utc();
            $this->checkTime($start, $end);
            $this->conflict($application, $start, $end);
            if ($meeting->scheduled_at->equalTo($start) && $meeting->ends_at?->equalTo($end)) {
                $meeting->update(['method' => $data['method'], 'location' => $data['location'] ?? '', 'notes' => $data['instructions'] ?? null]);
                $this->event($actor, $application, 'interview_details_updated');
                app(UserAlertService::class)->send([$application->student_id], 'Interview details updated', 'applications.show', $application->id, $actor);

                return 'updated';
            }
            $this->replace($application, [
                'scheduled_at' => $start, 'ends_at' => $end, 'created_by' => $actor->id,
                'method' => $data['method'], 'location' => $data['location'] ?? '',
                'notes' => $data['instructions'] ?? null, 'student_reply' => 'confirmed',
            ], 'Interview rescheduled', $actor);
            InterviewSlot::where('internship_application_id', $application->id)->where('status', 'offered')->update(['status' => 'cancelled']);
            $this->event($actor, $application, 'interview_rescheduled');

            return 'rescheduled';
        }, 3);
    }

    public function cancelMeeting(User $actor, InternshipApplication $application, int $meetingId): void
    {
        DB::transaction(function () use ($actor, $application, $meetingId): void {
            $this->lockParticipants($application);
            $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('companyResponse', $application);
            $this->open($application);
            $meeting = $application->interviews()->lockForUpdate()->findOrFail($meetingId);
            WorkflowRules::check($meeting->status === 'scheduled' && $meeting->scheduled_at->isFuture(),
                'This booking has changed or already started. Reload the application.');
            $meeting->update(['status' => 'cancelled']);
            InterviewSlot::where('internship_application_id', $application->id)->whereIn('status', ['offered', 'booked'])->update(['status' => 'cancelled']);
            $this->event($actor, $application, 'interview_cancelled');
            app(UserAlertService::class)->send([$application->student_id, $actor->id],
                'Interview cancelled', 'applications.show', $application->id, $actor);
        }, 3);
    }

    private function event(User $actor, InternshipApplication $application, string $action): void
    {
        WorkflowEvent::create(['actor_id' => $actor->id, 'internship_application_id' => $application->id,
            'action' => $action, 'created_at' => now()]);
    }

    private function replace(InternshipApplication $application, array $values, string $title = 'Interview scheduled', ?User $actor = null): void
    {
        $application->interviews()->where('status', 'scheduled')->update(['status' => 'rescheduled']);
        InterviewSlot::where('internship_application_id', $application->id)->where('status', 'booked')->update(['status' => 'cancelled']);
        $application->interviews()->create($values + ['kind' => 'interview']);
        app(UserAlertService::class)->send([$application->student_id, $application->opportunity->company->user_id],
            $title, 'applications.show', $application->id, $actor);
        $application->student->notify(new RecruitmentUpdate($application->id, $title));
    }

    public function cancel(User $actor, InternshipApplication $application, int $slotId): void
    {
        DB::transaction(function () use ($actor, $application, $slotId) {
            $this->lockParticipants($application);
            $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('companyResponse', $application);
            $this->open($application);
            $slot = InterviewSlot::where('internship_application_id', $application->id)->lockForUpdate()->findOrFail($slotId);
            WorkflowRules::check($slot->status === 'offered', 'Only an unbooked slot can be removed.');
            $slot->update(['status' => 'cancelled']);
        }, 3);
    }
}
