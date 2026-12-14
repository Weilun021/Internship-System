<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Controllers\Internship;

use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\InterviewSlotRequest;
use App\Models\InternshipApplication;
use App\Services\Internship\InterviewBookingService;

class InterviewSlotController extends Controller
{
    public function store(InterviewSlotRequest $request, InternshipApplication $application, InterviewBookingService $service)
    {
        $service->offer($request->user(), $application, $request->validated());

        return redirect()->route('applications.show', $application)->with('status', 'Interview time added. The student can now book this slot.');
    }

    public function book(Request $request, InternshipApplication $application, int $slot, InterviewBookingService $service)
    {
        $service->book($request->user(), $application, $slot);

        return redirect()->route('applications.show', $application)->with('status', 'Your interview time is confirmed. No further confirmation is needed.');
    }

    public function destroy(Request $request, InternshipApplication $application, int $slot, InterviewBookingService $service)
    {
        $service->cancel($request->user(), $application, $slot);

        return redirect()->route('applications.show', $application)->with('status', 'The available interview time has been removed.');
    }

    public function updateMeeting(InterviewSlotRequest $request, InternshipApplication $application, int $meeting, InterviewBookingService $service)
    {
        $result = $service->reschedule($request->user(), $application, $meeting, $request->validated());

        return redirect()->route('applications.show', $application)->with('status', $result === 'rescheduled'
            ? 'Interview rescheduled successfully. The student has been notified of the new time.'
            : 'Interview details updated successfully. The student has been notified.');
    }

    public function cancelMeeting(Request $request, InternshipApplication $application, int $meeting, InterviewBookingService $service)
    {
        $service->cancelMeeting($request->user(), $application, $meeting);

        return redirect()->route('applications.show', $application)->with('status', 'Interview cancelled. The student has been notified.');
    }

    public function calendar(Request $request, InternshipApplication $application, int $meeting)
    {
        abort_unless($request->user()->can('studentDecision', $application) || $request->user()->can('companyResponse', $application), 403);
        $record = $application->interviews()->where('status', 'scheduled')->findOrFail($meeting);
        $escape = fn ($s) => str_replace(['\\', ';', ',', "\r", "\n"], ['\\\\', '\\;', '\\,', '', '\\n'], $s);
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Internship Portal//Interview//EN', 'BEGIN:VEVENT',
            'UID:interview-'.$record->id.'@internship-portal', 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$record->scheduled_at->copy()->utc()->format('Ymd\THis\Z'),
            'DTEND:'.($record->ends_at ?? $record->scheduled_at->copy()->addMinutes(30))->copy()->utc()->format('Ymd\THis\Z'),
            'SUMMARY:'.$escape('Interview: '.$application->opportunity->title),
            'LOCATION:'.$escape($record->location), 'DESCRIPTION:'.$escape($record->notes ?? ''),
            'END:VEVENT', 'END:VCALENDAR'];
        $folded = array_map(function ($line) {
            $chunks = [];
            while (strlen($line) > 73) {
                $chunk = mb_strcut($line, 0, 73, 'UTF-8');
                $chunks[] = $chunk;
                $line = substr($line, strlen($chunk));
            }
            $chunks[] = $line;

            return implode("\r\n ", $chunks);
        }, $lines);

        return response(implode("\r\n", $folded)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8', 'Content-Disposition' => 'attachment; filename="interview.ics"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
