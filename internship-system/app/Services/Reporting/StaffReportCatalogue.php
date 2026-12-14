<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Enums\UserRole;
use App\Models\User;

final class StaffReportCatalogue
{
    public const ADMIN = [
        'programme_overview' => 'Internship overview report',
        'student_applications' => 'Student application report',
        'company_placements' => 'Company & internship placement report',
        'student_supervision' => 'Student progress & Supervisor report',
        'programme_performance' => 'Internship performance & completion report',
    ];

    public const SUPERVISOR = [
        'assigned_students' => 'Assigned student report',
        'weekly_submissions' => 'Weekly report submission report',
        'student_evaluations' => 'Student evaluation report',
        'internship_completion' => 'Internship progress & completion report',
    ];

    public static function types(User $actor): array
    {
        return match ($actor->role) {
            UserRole::Admin => self::ADMIN,
            UserRole::Supervisor => self::SUPERVISOR,
            default => [],
        };
    }

    public static function resolve(User $actor, mixed $type): mixed
    {
        if (! is_string($type) && $type !== null) {
            return $type;
        }
        $admin = $actor->role === UserRole::Admin;
        $legacy = ['overview' => $admin ? 'programme_overview' : 'assigned_students',
            'placements' => $admin ? 'programme_overview' : 'assigned_students',
            'applications' => $admin ? 'student_applications' : 'assigned_students',
            'opportunities' => $admin ? 'company_placements' : 'assigned_students',
            'progress' => $admin ? 'student_supervision' : 'weekly_submissions',
            'evaluations' => $admin ? 'programme_performance' : 'student_evaluations'];

        return $type === null ? array_key_first(self::types($actor)) : ($legacy[$type] ?? $type);
    }

    public static function statuses(string $type): array
    {
        return match ($type) {
            'student_applications' => ['pending' => 'Pending', 'accepted' => 'Offer accepted', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn', 'offered' => 'Offer awaiting decision', 'declined' => 'Offer declined', 'expired' => 'Offer expired'],
            'weekly_submissions' => ['missing' => 'Missing', 'upcoming' => 'Upcoming', 'submitted' => 'Pending review', 'approved' => 'Approved', 'changes_requested' => 'Corrections requested', 'draft' => 'Draft', 'late' => 'Late submission'],
            'student_evaluations' => ['not_set_up' => 'Not set up', 'draft' => 'Awaiting evaluation', 'submitted' => 'Evaluated'],
            'company_placements' => ['pending' => 'Pending verification', 'approved' => 'Approved', 'rejected' => 'Rejected', 'changes_requested' => 'Changes requested'],
            default => ['unplaced' => 'Without placement', 'confirmed' => 'Confirmed', 'active' => 'Ongoing', 'completed' => 'Completed', 'terminated' => 'Ended early', 'follow_up' => 'Needs follow-up'],
        };
    }
}
